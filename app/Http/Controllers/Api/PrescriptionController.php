<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PrescriptionResource;
use App\Models\Prescription;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    public function index(Request $request)
    {
        return PrescriptionResource::collection(
            $this->visibleTo($request)->with([
                'medicalRecord.registration.patient',
                'medicalRecord.doctor',
                'details.medicine',
            ])->latest()->paginate(20)
        );
    }

    public function show(Request $request, Prescription $prescription)
    {
        $prescription = $this->visibleTo($request)
            ->with(['medicalRecord.registration.patient', 'medicalRecord.doctor', 'details.medicine'])
            ->whereKey($prescription->id)->firstOrFail();

        return new PrescriptionResource($prescription);
    }

    private function visibleTo(Request $request)
    {
        $user = $request->user();

        return Prescription::query()
            ->when($user->hasRole('farmasi'), fn ($q) => $q->whereHas(
                'medicalRecord.registration',
                fn ($registration) => $registration->where('branch_id', $user->branch_id)
            ))
            ->when($user->hasRole('dokter'), fn ($q) => $q->whereHas(
                'medicalRecord.doctor',
                fn ($doctor) => $doctor->where('user_id', $user->id)
            ));
    }
}
