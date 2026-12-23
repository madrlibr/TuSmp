<?php

namespace App\Http\Requests\Absensi;

use App\Models\Absensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KoreksiMassalRequest extends FormRequest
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
        $rules = [
            'kelas_id' => [
                'nullable',
                'exists:kelas,id',
                'required_without_all:tingkat_id,tanggal_mulai,tanggal_selesai,status,ids',
            ],
            'ids' => ['nullable', 'array', 'min:1', 'required_without_all:kelas_id,tingkat_id,tanggal_mulai,tanggal_selesai,status'],
            'ids.*' => ['integer', 'exists:absensi,id'],
            'tingkat_id' => ['nullable', 'exists:tingkat,id'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'mode' => ['nullable', Rule::in([Absensi::MODE_MASUK, Absensi::MODE_PULANG])],
            'status' => ['nullable', Rule::in([
                Absensi::STATUS_HADIR,
                Absensi::STATUS_TERLAMBAT,
                Absensi::STATUS_SAKIT,
                Absensi::STATUS_IZIN,
                Absensi::STATUS_ALPA,
            ])],
            'status_baru' => ['required', Rule::in([
                Absensi::STATUS_HADIR,
                Absensi::STATUS_SAKIT,
                Absensi::STATUS_IZIN,
                Absensi::STATUS_ALPA,
            ])],
        ];

        if (! $this->routeIs('admin.koreksi-massal.preview')) {
            $rules['alasan'] = ['required', 'string', 'max:500'];
        }

        return $rules;
    }

    /**
     * Get custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kelas_id.required_without_all' => 'Minimal satu filter harus diisi.',
            'status_baru.required' => 'Status baru wajib dipilih.',
            'alasan.required' => 'Alasan koreksi massal wajib diisi.',
        ];
    }
}
