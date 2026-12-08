<?php

namespace App\Http\Resources;

use App\Enums\QueueStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QueueStatusLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'status_lama' => QueueStatus::tryFrom($this->status_lama)?->label() ?? $this->status_lama,
            'status_baru' => QueueStatus::tryFrom($this->status_baru)?->label() ?? $this->status_baru,
            'diubah_oleh' => $this->changedBy?->nama_lengkap,
            'waktu' => $this->created_at?->toIso8601String(),
        ];
    }
}
