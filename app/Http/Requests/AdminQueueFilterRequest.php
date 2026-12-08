<?php

namespace App\Http\Requests;

use App\Enums\QueueStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminQueueFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', Rule::when($this->filled('from'), ['after_or_equal:from'])],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'status' => ['nullable', Rule::enum(QueueStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }
}
