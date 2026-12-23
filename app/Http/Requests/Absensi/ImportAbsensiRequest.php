<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportAbsensiRequest extends FormRequest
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
            'file' => ['required', 'file', 'mimes:xlsx,csv', 'max:5120'],
            'jenis' => ['nullable', Rule::in(['siswa', 'guru'])],
            'tahun_ajaran_id' => ['nullable', 'exists:tahun_ajaran,id'],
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
            'file.required' => 'File absensi wajib diunggah.',
            'file.mimes' => 'Format file harus XLSX atau CSV.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ];
    }
}
