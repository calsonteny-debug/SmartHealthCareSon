<?php

namespace App\Http\Requests;

use App\Enums\QueueStatus;
use App\Models\Queue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQueueStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $queue = $this->route('queue');

        if ($user?->hasRole('admin') && $queue instanceof Queue) {
            return true;
        }

        return $user?->hasRole('dokter')
            && $queue instanceof Queue
            && $queue->registration()
                ->whereHas('schedule.doctor', fn ($query) => $query->where('user_id', $user->id))
                ->exists();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(QueueStatus::class)],
        ];
    }
}
