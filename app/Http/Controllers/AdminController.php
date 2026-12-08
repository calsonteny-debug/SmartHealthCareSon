<?php
namespace App\Http\Controllers;

use App\Models\{Branch, Doctor, Medicine, Registration, Schedule, User};
use App\Services\RegistrationService;
use Illuminate\Http\Request;

// Modul admin RS: Data Cabang dan kelola Jadwal Dokter.
class AdminController extends Controller
{
    public const STOK_MENIPIS = 50;

    public function branches()
    {
        $pluck = fn ($q) => $q->pluck('c', 'branch_id');
        $doctors = $pluck(Doctor::selectRaw('branch_id, count(*) as c')->groupBy('branch_id'));
        $staff = $pluck(User::whereNotNull('branch_id')->selectRaw('branch_id, count(*) as c')->groupBy('branch_id'));
        $low = $pluck(Medicine::where('stok', '<=', self::STOK_MENIPIS)->selectRaw('branch_id, count(*) as c')->groupBy('branch_id'));
        $today = $pluck(Registration::whereDate('tanggal_daftar', today())->selectRaw('branch_id, count(*) as c')->groupBy('branch_id'));
        $sched = $pluck(Schedule::whereDate('tanggal', '>=', today())->where('status', 'aktif')->selectRaw('branch_id, count(*) as c')->groupBy('branch_id'));

        return view('admin.branches', [
            'branches' => Branch::orderBy('id')->get(),
            'doctors' => $doctors, 'staff' => $staff, 'low' => $low, 'today' => $today, 'sched' => $sched,
            'batas' => self::STOK_MENIPIS,
        ]);
    }

    public function schedules(Request $request)
    {
        $branchId = $request->integer('branch_id') ?: null;
        $schedules = Schedule::with(['doctor.specialty', 'branch'])
            ->withCount(['registrations as terisi' => fn ($q) => $q->whereIn('status', ['menunggu', 'dipanggil', 'selesai'])])
            ->whereDate('tanggal', '>=', today())
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('tanggal')->orderBy('branch_id')->limit(200)->get();

        return view('admin.schedules', ['schedules' => $schedules, 'branches' => Branch::orderBy('id')->get(), 'branchId' => $branchId]);
    }

    public function updateSchedule(Request $request, Schedule $schedule, RegistrationService $svc)
    {
        $d = $request->validate(['status' => 'required|in:aktif,berubah,dibatalkan']);
        $terdampak = $svc->updateScheduleStatus($schedule, $d['status'], $request->user());
        $msg = "Status jadwal diubah menjadi {$d['status']}.";
        if ($terdampak > 0) {
            $msg .= " {$terdampak} pendaftar ditandai perlu jadwal ulang.";
        }

        return back()->with('ok', $msg);
    }
}
