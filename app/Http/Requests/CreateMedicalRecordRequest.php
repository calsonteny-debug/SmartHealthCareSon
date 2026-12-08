<?php

namespace App\Http\Requests;

use App\Models\Registration;
use App\Services\RecordService;
use Illuminate\Foundation\Http\FormRequest;

class CreateMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $registration = $this->route('registration');

        return $user?->hasRole('dokter')
            && $registration instanceof Registration
            && $registration->schedule()->whereHas('doctor', fn ($query) => $query->where('user_id', $user->id))->exists();
    }

    public function rules(): array
    {
        return RecordService::rules();
    }
}
