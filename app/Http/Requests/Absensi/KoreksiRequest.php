<?php

namespace App\Http\Requests\Absensi;

use App\Models\Absensi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KoreksiRequest extends FormRequest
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
            'status' => ['required', Rule::in([
                Absensi::STATUS_HADIR,
                Absensi::STATUS_TERLAMBAT,
                Absensi::STATUS_SAKIT,
                Absensi::STATUS_IZIN,
                Absensi::STATUS_ALPA,
            ])],
            'waktu' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'alasan' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * Teachers do not have a late status, including after a correction.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $absensi = $this->route('absensi');

                if ($absensi?->user_id !== null
                    && $this->input('status') === Absensi::STATUS_TERLAMBAT) {
                    $validator->errors()->add('status', 'Guru tidak mengenal status terlambat.');
                }
            },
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
            'status.required' => 'Status wajib dipilih.',
            'waktu.required' => 'Waktu wajib diisi.',
            'alasan.required' => 'Alasan koreksi wajib diisi.',
        ];
    }
}
