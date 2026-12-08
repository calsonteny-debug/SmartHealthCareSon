<?php

namespace App\Http\Requests;

use App\Models\Medicine;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMedicineRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $medicine = $this->route('medicine');

        return $user && (
            $user->hasRole('admin')
            || ($user->hasRole('farmasi') && $medicine instanceof Medicine && (int) $medicine->branch_id === (int) $user->branch_id)
        );
    }

    public function rules(): array
    {
        $medicine = $this->route('medicine');

        return [
            'nama_obat' => [
                'sometimes', 'string', 'max:100',
                Rule::unique('medicines')->where('branch_id', $medicine->branch_id)->ignore($medicine->id),
            ],
            'stok' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'satuan' => ['sometimes', 'string', 'max:20'],
        ];
    }
}
