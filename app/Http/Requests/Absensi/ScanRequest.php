<?php

namespace App\Http\Requests\Absensi;

use App\Models\Absensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(['siswa', 'guru', 'tendik'])],
            'kode_qr' => ['required', 'string', 'max:255'],
            'mode' => [
                'nullable',
                Rule::in([Absensi::MODE_MASUK, Absensi::MODE_PULANG]),
                Rule::requiredIf(fn () => $this->input('jenis') === 'siswa'),
            ],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_if:koordinat_manual,1'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_if:koordinat_manual,1'],
            'koordinat_manual' => ['nullable', 'boolean'],
            'alasan' => ['nullable', 'string', 'max:500', 'required_if:koordinat_manual,1'],
            'piket_override' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis.required' => 'Jenis absensi wajib dipilih.',
            'kode_qr.required' => 'Kode QR wajib diisi.',
            'mode.required_if' => 'Mode scan wajib dipilih untuk siswa.',
            'latitude.numeric' => 'Latitude harus berupa angka.',
            'longitude.numeric' => 'Longitude harus berupa angka.',
            'alasan.required_if' => 'Alasan input koordinat manual wajib diisi.',
        ];
    }
}
