<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'registration_id' => $this->registration_id,
            'metode_bayar' => $this->metode_bayar,
            'jumlah' => $this->jumlah,
            'status' => $this->status,
            'bpjs_reference' => $this->bpjs_reference,
            'tanggal_bayar' => $this->tanggal_bayar?->toISOString(),
        ];
    }
}
