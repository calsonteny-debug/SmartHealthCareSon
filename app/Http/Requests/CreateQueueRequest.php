<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateQueueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('pasien') ?? false;
    }

    public function rules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
        ];
    }
}
