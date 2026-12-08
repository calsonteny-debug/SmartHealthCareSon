<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrescriptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tanggal' => $this->tanggal?->toDateString(),
            'keterangan' => $this->keterangan,
            'patient' => $this->whenLoaded('medicalRecord', fn () => [
                'id' => $this->medicalRecord->registration->patient->id,
                'nama' => $this->medicalRecord->registration->patient->nama,
                'no_rm' => $this->medicalRecord->registration->patient->no_rm,
            ]),
            'details' => $this->whenLoaded('details', fn () => $this->details->map(function ($detail) {
                return [
                    'medicine' => new MedicineResource($detail->medicine),
                    'jumlah' => $detail->jumlah,
                    'dosis' => $detail->dosis,
                ];
            })),
        ];
    }
}
