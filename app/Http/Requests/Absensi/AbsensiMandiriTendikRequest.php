<?php

namespace App\Http\Requests\Absensi;

use App\Models\AbsensiTendik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AbsensiMandiriTendikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([
                AbsensiTendik::STATUS_SAKIT,
                AbsensiTendik::STATUS_IZIN,
            ])],
            'alasan' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status absen wajib dipilih.',
            'alasan.required' => 'Alasan sakit atau izin wajib diisi.',
        ];
    }
}
