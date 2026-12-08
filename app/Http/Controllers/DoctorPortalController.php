<?php
namespace App\Http\Controllers;

use App\Models\{Registration, Schedule};
use Illuminate\Http\Request;

// Portal dokter: Jadwal Praktik & Daftar Pasien (hanya data dokter yang login).
class DoctorPortalController extends Controller
{
    private const AKTIF_UNTUK_KUOTA = ['menunggu', 'dipanggil', 'selesai'];

    public function schedule(Request $request)
    {
        $doctor = $request->user()->doctor()->with('specialty', 'branch')->firstOrFail();
        $base = fn () => Schedule::where('doctor_id', $doctor->id)
            ->withCount(['registrations as terisi' => fn ($q) => $q->whereIn('status', self::AKTIF_UNTUK_KUOTA)]);

        return view('doctor.schedule', [
            'doctor' => $doctor,
            'upcoming' => $base()->whereDate('tanggal', '>=', today())->orderBy('tanggal')->orderBy('jam_mulai')->get(),
            'past' => $base()->whereDate('tanggal', '<', today())->whereDate('tanggal', '>=', today()->subDays(14))
                ->orderByDesc('tanggal')->get(),
        ]);
    }

    public function patients(Request $request)
    {
        $doctor = $request->user()->doctor()->firstOrFail();
        $q = trim((string) $request->query('q', ''));

        $regs = Registration::with(['patient', 'schedule'])
            ->whereHas('schedule', fn ($s) => $s->where('doctor_id', $doctor->id))
            ->when($q !== '', fn ($query) => $query->whereHas('patient', fn ($p) => $p
                ->where('nama', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%")))
            ->limit(1000)->get();

        $patients = $regs->groupBy('patient_id')->map(function ($rows) {
            $last = $rows->sortByDesc(fn ($r) => $r->schedule->tanggal)->first();

            return [
                'patient' => $last->patient,
                'kunjungan' => $rows->where('status', 'selesai')->count(),
                'terakhir' => $last->schedule->tanggal,
                'status' => $last->status,
            ];
        })->sortByDesc('terakhir')->values();

        return view('doctor.patients', ['patients' => $patients, 'q' => $q]);
    }
}
