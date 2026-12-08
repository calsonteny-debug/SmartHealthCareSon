<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'nama_obat' => $this->nama_obat,
            'stok' => $this->stok,
            'satuan' => $this->satuan,
        ];
    }
}
