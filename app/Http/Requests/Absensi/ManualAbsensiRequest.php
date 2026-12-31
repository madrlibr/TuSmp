<?php

namespace App\Http\Requests\Absensi;

use App\Models\Absensi;
use App\Models\AbsensiTendik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ManualAbsensiRequest extends FormRequest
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
            'student_id' => [
                'nullable',
                'exists:students,id',
                'prohibited_if:jenis,guru',
                Rule::requiredIf(fn () => $this->input('jenis') === 'siswa' && ! $this->filled('student_ids')),
            ],
            'student_ids' => ['nullable', 'array', 'min:1', 'prohibited_if:jenis,guru'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'user_id' => [
                'nullable',
                'exists:users,id',
                'prohibited_if:jenis,siswa',
                Rule::requiredIf(fn () => $this->input('jenis') === 'guru' && ! $this->filled('user_ids')),
            ],
            'user_ids' => ['nullable', 'array', 'min:1', 'prohibited_if:jenis,siswa'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'ruangan_id' => ['nullable', 'integer', 'exists:ruangans,id', 'prohibited_unless:jenis,tendik'],
            'cakupan' => ['nullable', Rule::in(['slot', 'harian']), 'prohibited_unless:jenis,guru'],
            'jam_pelajaran_ids' => ['nullable', 'array', 'min:1', 'prohibited_unless:jenis,guru'],
            'jam_pelajaran_ids.*' => ['integer', 'exists:jam_pelajaran,id'],
            'mode' => [
                'nullable',
                Rule::in([Absensi::MODE_MASUK, Absensi::MODE_PULANG]),
                Rule::requiredIf(fn () => $this->input('jenis') === 'siswa'),
            ],
            'tanggal' => ['required', 'date'],
            'waktu' => ['required', 'date'],
            'status' => ['required', Rule::in([
                Absensi::STATUS_HADIR,
                Absensi::STATUS_TERLAMBAT,
                Absensi::STATUS_SAKIT,
                Absensi::STATUS_IZIN,
                Absensi::STATUS_ALPA,
            ])],
            'alasan' => ['required', 'string', 'max:500'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Teachers only have hadir, sakit, and izin statuses, and require slots when cakupan=slot.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('jenis') === 'tendik'
                    && ! array_key_exists($this->input('status'), AbsensiTendik::STATUS_OPTIONS)) {
                    $validator->errors()->add('status', 'Status tendik hanya boleh hadir, sakit, atau izin.');

                    return;
                }

                if ($this->input('jenis') !== 'guru') {
                    return;
                }

                if (! in_array($this->input('status'), Absensi::STATUS_GURU, true)) {
                    $validator->errors()->add('status', 'Status guru hanya boleh hadir, sakit, atau izin.');
                }

                $cakupan = $this->input('cakupan') ?: 'harian';
                $adaJam = filled($this->input('jam_pelajaran_ids'));

                if ($cakupan === 'slot' && ! $adaJam) {
                    $validator->errors()->add('jam_pelajaran_ids', 'Jam pelajaran wajib dipilih.');
                }

                if ($cakupan === 'harian' && $adaJam) {
                    $validator->errors()->add('jam_pelajaran_ids', 'Jam pelajaran hanya diisi untuk cakupan per jam pelajaran.');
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
            'jenis.required' => 'Jenis absensi wajib dipilih.',
            'student_id.required_if' => 'Siswa wajib dipilih.',
            'student_id.exists' => 'Siswa tidak ditemukan.',
            'user_id.required_if' => 'Guru wajib dipilih.',
            'user_id.exists' => 'Guru tidak ditemukan.',
            'mode.required' => 'Mode wajib dipilih.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'waktu.required' => 'Waktu wajib diisi.',
            'alasan.required' => 'Alasan absensi manual wajib diisi.',
            'cakupan.in' => 'Cakupan absensi guru tidak valid.',
            'cakupan.prohibited_if' => 'Cakupan hanya berlaku untuk absensi guru.',
            'jam_pelajaran_ids.prohibited_if' => 'Jam pelajaran hanya berlaku untuk absensi guru.',
            'jam_pelajaran_ids.*.exists' => 'Jam pelajaran tidak ditemukan.',
        ];
    }
}
