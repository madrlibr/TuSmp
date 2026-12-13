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
            'jenis' => ['required', Rule::in(['siswa', 'guru'])],
            'kode_qr' => ['required_if:jenis,siswa', 'nullable', 'string', 'max:255'],
            'mode' => ['required', Rule::in([Absensi::MODE_MASUK, Absensi::MODE_PULANG])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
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
            'kode_qr.required_if' => 'Kode QR siswa wajib diisi.',
            'mode.required' => 'Mode scan wajib dipilih.',
            'latitude.numeric' => 'Latitude harus berupa angka.',
            'longitude.numeric' => 'Longitude harus berupa angka.',
        ];
    }
}
