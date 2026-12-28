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
     * Teachers only have hadir, sakit, and izin statuses, including after a correction.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $absensi = $this->route('absensi');

                if ($absensi?->user_id !== null
                    && ! in_array($this->input('status'), Absensi::STATUS_GURU, true)) {
                    $validator->errors()->add('status', 'Status guru hanya boleh hadir, sakit, atau izin.');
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
