<?php
namespace App\Services;

use App\Models\{Branch, Payment, Registration};
use Illuminate\Support\Carbon;

class ReportService
{
    public const MAX_DAYS = 366;

    /**
     * Normalisasi rentang tanggal dari input mentah: default 7 hari terakhir,
     * input rusak diabaikan, urutan dibalik bila terbalik, maksimal MAX_DAYS.
     * @return array{0: Carbon, 1: Carbon} [awal hari, akhir hari]
     */
    public static function range(?string $from, ?string $to): array
    {
        $parse = function (?string $v, Carbon $fallback): Carbon {
            if (! $v) {
                return $fallback;
            }
            try {
                return Carbon::parse($v)->startOfDay();
            } catch (\Throwable) {
                return $fallback;
            }
        };
        $end = $parse($to, Carbon::today());
        $start = $parse($from, $end->copy()->subDays(6));
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }
        if ($start->diffInDays($end) > self::MAX_DAYS) {
            $start = $end->copy()->subDays(self::MAX_DAYS);
        }

        return [$start->copy()->startOfDay(), $end->copy()->endOfDay()];
    }

    /** Laporan operasional per cabang + tren harian untuk rentang tanggal pendaftaran. */
    public function build(Carbon $from, Carbon $to, ?int $branchId = null): array
    {
        $branches = Branch::orderBy('id')->when($branchId, fn ($q) => $q->whereKey($branchId))->get();

        $regs = Registration::query()
            ->whereBetween('tanggal_daftar', [$from, $to])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('branch_id, status, count(*) as total')
            ->groupBy('branch_id', 'status')->get();

        $pay = Payment::query()
            ->join('registrations', 'registrations.id', '=', 'payments.registration_id')
            ->whereBetween('registrations.tanggal_daftar', [$from, $to])
            ->when($branchId, fn ($q) => $q->where('registrations.branch_id', $branchId))
            ->selectRaw('registrations.branch_id as branch_id, payments.status as pstatus, count(*) as total, sum(payments.jumlah) as nominal')
            ->groupBy('registrations.branch_id', 'payments.status')->get();

        $rows = $branches->map(function ($b) use ($regs, $pay) {
            $r = $regs->where('branch_id', $b->id);
            $p = $pay->where('branch_id', $b->id);
            $n = fn (string $s) => (int) $r->where('status', $s)->sum('total');

            return [
                'id' => $b->id, 'cabang' => $b->nama_branch, 'kota' => $b->kota,
                'pendaftaran' => (int) $r->sum('total'),
                'selesai' => $n('selesai'),
                'batal' => $n('batal') + $n('perlu_jadwal_ulang'),
                'pendapatan' => (int) $p->where('pstatus', 'lunas')->sum('nominal'),
                'bpjs_pending' => (int) $p->where('pstatus', 'pending_bpjs')->sum('total'),
                'bpjs_pending_nominal' => (int) $p->where('pstatus', 'pending_bpjs')->sum('nominal'),
            ];
        })->values()->all();

        $daily = Registration::query()
            ->whereBetween('tanggal_daftar', [$from, $to])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('date(tanggal_daftar) as tgl, count(*) as total')
            ->groupBy('tgl')->orderBy('tgl')->get()
            ->map(fn ($r) => ['tanggal' => $r->tgl, 'total' => (int) $r->total])->all();

        $totals = [];
        foreach (['pendaftaran', 'selesai', 'batal', 'pendapatan', 'bpjs_pending', 'bpjs_pending_nominal'] as $k) {
            $totals[$k] = array_sum(array_column($rows, $k));
        }

        return ['rows' => $rows, 'daily' => $daily, 'totals' => $totals];
    }

    /** Pembayaran BPJS yang masih menunggu klaim ulang. */
    public function pendingClaims(?int $branchId = null, int $limit = 50)
    {
        return Payment::with('registration.patient', 'registration.branch')
            ->where('status', 'pending_bpjs')
            ->when($branchId, fn ($q) => $q->whereHas('registration', fn ($r) => $r->where('branch_id', $branchId)))
            ->latest()->limit($limit)->get();
    }
}
