<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientRequest extends FormRequest
{
    public function authorize(): bool { return true; } // dijaga middleware role

    public function rules(): array
    {
        $id = $this->route('patient')?->id ?? $this->route('patient');
        return [
            'nama' => ['required', 'string', 'max:100'],
            'nik' => ['required', 'digits:16', Rule::unique('patients', 'nik')->ignore($id)],
            'tgl_lahir' => ['required', 'date', 'before:today'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'alamat' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'regex:/^(\+62|0)[0-9]{8,13}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.unique' => 'NIK sudah terdaftar. Pasien tidak boleh tercatat dua kali.',
            'nik.digits' => 'NIK harus 16 digit angka.',
            'no_hp.regex' => 'Format nomor HP tidak valid.',
        ];
    }
}
