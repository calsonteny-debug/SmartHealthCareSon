<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateMedicalRecordRequest;
use App\Http\Resources\MedicalRecordResource;
use App\Models\{Patient, Registration, Schedule};
use App\Services\{BpjsService, RecordService, RegistrationService};
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function store(Request $request, RegistrationService $svc)
    {
        $u = $request->user();
        $d = $request->validate([
            'patient_id' => [$u->hasRole('pasien') ? 'nullable' : 'required', 'integer', 'exists:patients,id'],
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
        ]);
        $patient = $u->hasRole('pasien') ? $u->patient()->firstOrFail() : Patient::findOrFail($d['patient_id']);
        $schedule = Schedule::findOrFail($d['schedule_id']);
        abort_unless(
            ! $u->hasRole('administrasi') || ($u->branch_id !== null && (int) $schedule->branch_id === (int) $u->branch_id),
            403,
            'Petugas hanya dapat mendaftarkan pasien ke jadwal cabangnya.'
        );
        return response()->json($svc->register($patient, $schedule->id), 201);
    }

    public function payBpjs(Request $request, Registration $registration, BpjsService $bpjs)
    {
        $user = $request->user();
        abort_unless(
            $user->hasRole('admin') || ($user->hasRole('administrasi') && $user->branch_id !== null && (int) $registration->branch_id === (int) $user->branch_id),
            403,
            'Petugas hanya dapat memproses klaim dari cabangnya.'
        );
        $d = $request->validate(['jumlah' => 'required|integer|min:0|max:100000000']);
        $p = $bpjs->claim($registration, $d['jumlah']);
        return response()->json($p, $p->status === 'lunas' ? 201 : 202); // 202 = diterima, klaim menyusul
    }

    public function medicalRecord(CreateMedicalRecordRequest $request, Registration $registration, RecordService $svc)
    {
        $rec = $svc->create($registration->load('schedule'), $request->user()->doctor()->firstOrFail(), $request->validated());
        return (new MedicalRecordResource($rec->load(['registration.patient', 'doctor', 'prescription.details.medicine'])))
            ->response()->setStatusCode(201);
    }
}
