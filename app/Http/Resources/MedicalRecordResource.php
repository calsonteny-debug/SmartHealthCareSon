<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicalRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'diagnosis' => $this->diagnosis,
            'tindakan' => $this->tindakan,
            'catatan' => $this->catatan,
            'created_at' => $this->created_at?->toISOString(),
            'patient' => $this->whenLoaded('registration', fn () => [
                'id' => $this->registration->patient->id,
                'nama' => $this->registration->patient->nama,
                'no_rm' => $this->registration->patient->no_rm,
            ]),
            'doctor' => $this->whenLoaded('doctor', fn () => [
                'id' => $this->doctor->id,
                'nama' => $this->doctor->nama_dokter,
            ]),
            'prescription' => PrescriptionResource::make($this->whenLoaded('prescription')),
        ];
    }
}
