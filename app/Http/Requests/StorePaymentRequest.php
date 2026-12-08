<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'administrasi') ?? false;
    }

    public function rules(): array
    {
        return [
            'metode_bayar' => ['required', 'in:tunai,transfer,bpjs'],
            'jumlah' => ['required', 'integer', 'min:0', 'max:100000000'],
        ];
    }
}
