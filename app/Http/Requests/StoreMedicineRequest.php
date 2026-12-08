<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicineRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && (
            $user->hasRole('admin')
            || ($user->hasRole('farmasi') && (int) $this->input('branch_id') === (int) $user->branch_id)
        );
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'nama_obat' => [
                'required', 'string', 'max:100',
                Rule::unique('medicines')->where('branch_id', $this->input('branch_id')),
            ],
            'stok' => ['required', 'integer', 'min:0', 'max:1000000'],
            'satuan' => ['required', 'string', 'max:20'],
        ];
    }
}
