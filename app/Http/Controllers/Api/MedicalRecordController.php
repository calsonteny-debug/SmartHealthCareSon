<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MedicalRecordResource;
use App\Models\{MedicalRecord, User};
use Illuminate\Http\Request;

class MedicalRecordController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = MedicalRecord::with(['registration.patient', 'doctor', 'prescription.details.medicine'])->latest();

        if ($user->hasRole('pasien')) {
            $query->whereHas('registration.patient', fn ($q) => $q->where('user_id', $user->id));
        } elseif ($user->hasRole('dokter')) {
            $query->whereHas('doctor', fn ($q) => $q->where('user_id', $user->id));
        }

        return MedicalRecordResource::collection($query->paginate(20));
    }

    public function show(Request $request, MedicalRecord $medicalRecord)
    {
        $this->authorizeView($request->user(), $medicalRecord);

        return new MedicalRecordResource($medicalRecord->load([
            'registration.patient',
            'doctor',
            'prescription.details.medicine',
        ]));
    }

    private function authorizeView(User $user, MedicalRecord $record): void
    {
        if ($user->hasRole('admin')) {
            return;
        }

        if ($user->hasRole('pasien')) {
            abort_unless($record->registration()->whereHas('patient', fn ($q) => $q->where('user_id', $user->id))->exists(), 403);
            return;
        }

        if ($user->hasRole('dokter')) {
            abort_unless($record->doctor()->where('user_id', $user->id)->exists(), 403);
            return;
        }

        abort(403);
    }
}
