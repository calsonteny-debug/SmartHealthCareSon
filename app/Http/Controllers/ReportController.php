<?php
namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\{BpjsService, ReportService};
use Illuminate\Http\Request;

// Laporan lintas cabang untuk admin & manajemen (+ klaim ulang BPJS oleh admin).
class ReportController extends Controller
{
    public function index(Request $request, ReportService $svc)
    {
        [$from, $to, $branchId] = $this->filters($request);

        return view('reports.index', [
            'from' => $from, 'to' => $to, 'branchId' => $branchId,
            'branches' => Branch::orderBy('id')->get(),
            'report' => $svc->build($from, $to, $branchId),
            'pending' => $svc->pendingClaims($branchId),
        ]);
    }

    public function export(Request $request, ReportService $svc)
    {
        [$from, $to, $branchId] = $this->filters($request);
        $report = $svc->build($from, $to, $branchId);
        $name = 'laporan-'.$from->toDateString().'_'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Cabang', 'Pendaftaran', 'Selesai', 'Batal/Jadwal ulang', 'Pendapatan lunas (Rp)', 'Klaim BPJS tertunda', 'Nominal tertunda (Rp)']);
            foreach ($report['rows'] as $r) {
                fputcsv($out, [$r['cabang'], $r['pendaftaran'], $r['selesai'], $r['batal'], $r['pendapatan'], $r['bpjs_pending'], $r['bpjs_pending_nominal']]);
            }
            $t = $report['totals'];
            fputcsv($out, ['TOTAL', $t['pendaftaran'], $t['selesai'], $t['batal'], $t['pendapatan'], $t['bpjs_pending'], $t['bpjs_pending_nominal']]);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function retryBpjs(BpjsService $bpjs)
    {
        $r = $bpjs->retryPending();
        if ($r['processed'] === 0) {
            return back()->with('ok', 'Tidak ada klaim BPJS yang tertunda.');
        }
        if ($r['still_pending'] > 0) {
            return back()->withErrors(['bpjs' => "Klaim ulang: {$r['success']} berhasil, {$r['still_pending']} masih tertunda (API BPJS belum pulih)."]);
        }

        return back()->with('ok', "{$r['success']} klaim BPJS berhasil diproses ulang.");
    }

    private function filters(Request $request): array
    {
        [$from, $to] = ReportService::range($request->query('from'), $request->query('to'));
        $branchId = $request->integer('branch_id') ?: null;

        return [$from, $to, $branchId];
    }
}
