<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class KalenderLiburRequest extends FormRequest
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
            'tahun_ajaran_id' => ['nullable', 'integer', 'exists:tahun_ajaran,id'],
            'jenis' => ['required', Rule::in(['satuan', 'rentang'])],
            'cakupan' => ['required', Rule::in(['seluruh', 'tingkat', 'kelas'])],
            'tipe' => ['required', Rule::in(['acara', 'libur_penuh'])],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'target_tingkat_id' => ['nullable', 'required_if:cakupan,tingkat', 'exists:tingkat,id'],
            'target_kelas_id' => [
                'nullable',
                'exists:kelas,id',
                Rule::requiredIf(fn () => $this->input('cakupan') === 'kelas'
                    && empty($this->input('target_kelas_ids'))
                    && empty($this->input('target_kelas_id'))),
            ],
            'target_kelas_ids' => ['nullable', 'array', 'min:1'],
            'target_kelas_ids.*' => ['integer', 'exists:kelas,id'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'toleransi_terlambat' => ['nullable', 'integer', 'min:0'],
            'jam_auto_alpa' => ['nullable', 'date_format:H:i'],
            'jam_mulai_pulang' => ['nullable', 'date_format:H:i'],
            'durasi_pulang' => ['nullable', 'integer', 'min:0'],
            'is_libur' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Keep calendar consistency rules in one place with friendly messages.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $mulai = $this->input('tanggal_mulai');
                $selesai = $this->input('tanggal_selesai');

                if ($this->input('jenis') === 'satuan'
                    && is_string($mulai) && is_string($selesai) && $mulai !== $selesai) {
                    $validator->errors()->add(
                        'tanggal_selesai',
                        'Libur satuan harus memiliki tanggal mulai dan selesai yang sama.'
                    );
                }

                if ($this->input('tipe') === 'libur_penuh' && $this->punyaOverride()) {
                    $validator->errors()->add(
                        'tipe',
                        'Jadwal khusus hanya dapat ditambahkan pada entri acara.'
                    );
                }
            },
        ];
    }

    /**
     * Determine whether any special schedule value was submitted.
     */
    private function punyaOverride(): bool
    {
        foreach (['jam_masuk', 'toleransi_terlambat', 'jam_auto_alpa', 'jam_mulai_pulang', 'durasi_pulang'] as $field) {
            $value = $this->input($field);

            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return filter_var($this->input('is_libur'), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Get custom validation messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cakupan.required' => 'Cakupan wajib dipilih.',
            'tipe.required' => 'Tipe wajib dipilih.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'target_tingkat_id.required_if' => 'Tingkat wajib dipilih untuk cakupan tingkat.',
            'target_kelas_id.required_if' => 'Kelas wajib dipilih untuk cakupan kelas.',
        ];
    }
}
