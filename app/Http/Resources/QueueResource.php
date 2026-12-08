<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QueueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_antrean' => $this->nomor_antrean,
            'status' => $this->effectiveStatus(),
            'status_label' => $this->statusLabel(),
            'status_logs' => $this->when(
                $request->user()?->hasRole('admin') && $this->resource->relationLoaded('statusLogs'),
                QueueStatusLogResource::collection($this->whenLoaded('statusLogs'))
            ),
            'registration' => $this->whenLoaded('registration', function () {
                $registration = $this->registration;

                return [
                    'id' => $registration->id,
                    'status' => $registration->status,
                    'patient' => [
                        'id' => $registration->patient->id,
                        'nama' => $registration->patient->nama,
                        'no_rm' => $registration->patient->no_rm,
                    ],
                    'doctor' => [
                        'id' => $registration->schedule->doctor->id,
                        'nama' => $registration->schedule->doctor->nama_dokter,
                        'spesialisasi' => $registration->schedule->doctor->specialty->nama_spesialisasi,
                    ],
                    'branch' => [
                        'id' => $registration->branch->id,
                        'nama' => $registration->branch->nama_branch,
                    ],
                    'schedule' => [
                        'tanggal' => $registration->schedule->tanggal->toDateString(),
                        'jam_mulai' => substr($registration->schedule->jam_mulai, 0, 5),
                        'jam_selesai' => substr($registration->schedule->jam_selesai, 0, 5),
                    ],
                    'pembayaran' => $registration->payment?->status,
                ];
            }),
        ];
    }
}
