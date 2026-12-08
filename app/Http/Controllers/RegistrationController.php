<?php
namespace App\Http\Controllers;

use App\Models\{Branch, Patient, Registration, Schedule};
use App\Services\RegistrationService;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $registrations = Registration::with(['patient', 'queue', 'schedule.doctor', 'branch', 'payment'])
            ->when($u->hasRole('pasien'), fn ($q) => $q->whereHas('patient', fn ($p) => $p->where('user_id', $u->id)))
            ->when($u->hasRole('administrasi'), fn ($q) => $q->where('branch_id', $u->branch_id))
            ->latest()->paginate(10);
        return view('registrations.index', compact('registrations'));
    }

    public function create(Request $request)
    {
        return view('registrations.create', [
            'branches' => Branch::query()
                ->when($request->user()->hasRole('administrasi'), fn ($q) => $q->whereKey($request->user()->branch_id))
                ->orderBy('nama_branch')->get(),
            'patients' => $request->user()->hasRole('pasien') ? collect() : Patient::orderBy('nama')->get(['id', 'nama', 'no_rm']),
        ]);
    }

    public function store(Request $request, RegistrationService $svc)
    {
        $u = $request->user();
        $d = $request->validate([
            'patient_id' => [$u->hasRole('pasien') ? 'nullable' : 'required', 'integer', 'exists:patients,id'],
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
        ]);
        // Pasien hanya boleh mendaftarkan dirinya sendiri (cegah IDOR).
        $patient = $u->hasRole('pasien') ? $u->patient()->firstOrFail() : Patient::findOrFail($d['patient_id']);
        $schedule = Schedule::findOrFail($d['schedule_id']);
        abort_unless(
            ! $u->hasRole('administrasi') || ($u->branch_id !== null && (int) $schedule->branch_id === (int) $u->branch_id),
            403,
            'Petugas hanya dapat mendaftarkan pasien ke jadwal cabangnya.'
        );
        $reg = $svc->register($patient, $schedule->id);
        $msg = 'Pendaftaran berhasil. Nomor antrean: '.$reg->queue->nomor_antrean;
        // Pasien diarahkan ke halaman "Pendaftaran Berhasil"; staf kembali ke daftar pendaftaran.
        return $u->hasRole('pasien')
            ? redirect()->route('registrations.show', $reg)->with('ok', $msg)
            : redirect()->route('registrations.index')->with('ok', $msg);
    }

    /** Halaman "Pendaftaran Berhasil" (pasien hanya boleh melihat miliknya sendiri). */
    public function show(Request $request, Registration $registration)
    {
        $u = $request->user();
        $registration->load(['patient', 'queue', 'schedule.doctor.specialty', 'branch']);
        abort_if($u->hasRole('pasien') && $registration->patient->user_id !== $u->id, 403, 'Bukan pendaftaran Anda.');
        return view('registrations.show', ['reg' => $registration]);
    }
}
