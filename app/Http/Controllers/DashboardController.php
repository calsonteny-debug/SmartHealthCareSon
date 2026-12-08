<?php
namespace App\Http\Controllers;

use App\Enums\QueueStatus;
use App\Models\{Branch, Medicine, Patient, Payment, Prescription, Queue, Registration};
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load('role');
        $data = ['user' => $user];
        if ($user->hasRole('pasien')) {
            $data['registrations'] = Registration::with(['queue', 'schedule.doctor', 'branch'])
                ->whereHas('patient', fn ($q) => $q->where('user_id', $user->id))->latest()->take(10)->get();
            // Janji berikutnya + ringkasan kunjungan untuk Beranda pasien
            $data['next'] = $data['registrations']->first(fn ($r) => in_array($r->queue?->effectiveStatus(), QueueStatus::aktif(), true)
                && $r->schedule->tanggal->gte(today()));
            $own = fn () => Registration::whereHas('patient', fn ($q) => $q->where('user_id', $user->id));
            $data['stat'] = [
                'total' => $own()->count(),
                'aktif' => $own()->whereIn('status', [QueueStatus::Menunggu->legacyValue(), QueueStatus::Dipanggil->legacyValue()])->count(),
                'selesai' => $own()->where('status', QueueStatus::Selesai->legacyValue())->count(),
            ];
        } elseif ($user->hasRole('dokter')) {
            $doctor = $user->doctor()->firstOrFail();
            $data['queues'] = Queue::with(['registration.patient', 'registration.schedule'])
                ->untukDokter($doctor)
                ->hariIni()
                ->get()
                ->sortBy(fn (Queue $queue) => $queue->registration->schedule->jam_mulai.'|'.$queue->nomor_antrean)
                ->values();
        } elseif ($user->hasRole('farmasi')) {
            $branch = fn ($q) => $q->where('branch_id', $user->branch_id);
            $data['pharmacy'] = [
                'resep_menunggu' => Prescription::where('status', Prescription::MENUNGGU)
                    ->whereHas('medicalRecord.registration', $branch)->count(),
                'diserahkan_hari_ini' => Prescription::where('status', Prescription::DISERAHKAN)->whereDate('diserahkan_at', today())
                    ->whereHas('medicalRecord.registration', $branch)->count(),
                'stok_menipis' => Medicine::where('branch_id', $user->branch_id)->where('stok', '<=', AdminController::STOK_MENIPIS)->count(),
            ];
        } else {
            $data['summary'] = self::summary();
        }
        return view('dashboard', $data);
    }

    /** Laporan operasional lintas cabang (dipakai web & API). */
    public static function summary(): array
    {
        return [
            'pasien' => Patient::count(),
            'pendaftaran_hari_ini' => Registration::whereDate('tanggal_daftar', today())->count(),
            'antrean_menunggu' => Queue::where('status_detail', QueueStatus::Menunggu->value)->count(),
            'pendapatan' => (int) Payment::where('status', 'lunas')->sum('jumlah'),
            'bpjs_pending' => Payment::where('status', 'pending_bpjs')->count(),
            'per_cabang' => Branch::withCount(['registrations' => fn ($q) => $q->whereDate('tanggal_daftar', today())])
                ->get()->map(fn ($b) => ['cabang' => $b->nama_branch, 'pendaftaran_hari_ini' => $b->registrations_count])->all(),
        ];
    }
}
