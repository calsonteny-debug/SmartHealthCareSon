<?php
namespace App\Http\Controllers;

use App\Models\{Branch, Schedule};
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    /** Jadwal Dokter: jadwal aktif mulai hari ini, dikelompokkan per dokter, bisa difilter per cabang. */
    public function index(Request $request)
    {
        $request->validate(['cabang' => ['nullable', 'integer', 'exists:branches,id']]);
        $branchId = $request->integer('cabang') ?: null;

        $schedules = Schedule::with(['doctor.specialty', 'branch'])
            ->withCount('registrations as terpakai')
            ->where('status', 'aktif')
            ->whereDate('tanggal', '>=', today())
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('tanggal')->orderBy('jam_mulai')->get();

        return view('schedules.index', [
            'branches' => Branch::orderBy('nama_branch')->get(),
            'branchId' => $branchId,
            'groups' => $schedules->groupBy('doctor_id'),
            'canRegister' => $request->user()->hasRole('pasien'),
        ]);
    }
}
