<?php

namespace App\Http\Requests\Absensi;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class JadwalHarianRequest extends FormRequest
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
        $tahunAjaranId = $this->input('tahun_ajaran_id');
        $id = $this->route('jadwalHarian')?->id;

        return [
            'tahun_ajaran_id' => ['required', 'integer', 'exists:tahun_ajaran,id'],
            'hari' => [
                'required',
                Rule::in(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu']),
                Rule::unique('jadwal_harian', 'hari')
                    ->where(fn ($query) => $query->where('tahun_ajaran_id', $tahunAjaranId))
                    ->ignore($id),
            ],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'toleransi_terlambat' => ['required', 'integer', 'min:0'],
            'jam_auto_alpa' => ['required', 'date_format:H:i'],
            'jam_mulai_pulang' => ['required', 'date_format:H:i'],
            'durasi_pulang' => ['required', 'integer', 'min:0'],
            'is_libur' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Validate the final auto-alpa boundary after merging the tolerance.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $masuk = $this->input('jam_masuk');
                $alpa = $this->input('jam_auto_alpa');
                $toleransi = $this->input('toleransi_terlambat');

                if (! is_string($masuk) || ! is_string($alpa) || ! is_numeric($toleransi)) {
                    return;
                }

                $batas = Carbon::parse($masuk)->addMinutes((int) $toleransi);

                if (Carbon::parse($alpa)->lessThan($batas)) {
                    $validator->errors()->add(
                        'jam_auto_alpa',
                        'jam_auto_alpa harus lebih besar atau sama dengan jam_masuk ditambah toleransi_terlambat.'
                    );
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
            'tahun_ajaran_id.required' => 'Tahun ajaran wajib dipilih.',
            'hari.required' => 'Hari wajib dipilih.',
            'hari.unique' => 'Jadwal untuk hari tersebut sudah ada pada tahun ajaran ini.',
            'jam_masuk.required' => 'Jam masuk wajib diisi.',
            'jam_masuk.date_format' => 'Jam masuk harus berformat HH:MM.',
            'toleransi_terlambat.required' => 'Toleransi keterlambatan wajib diisi.',
            'toleransi_terlambat.min' => 'Toleransi keterlambatan tidak boleh negatif.',
            'jam_auto_alpa.required' => 'Jam auto alpa wajib diisi.',
            'jam_mulai_pulang.required' => 'Jam mulai pulang wajib diisi.',
            'durasi_pulang.required' => 'Durasi pulang wajib diisi.',
            'durasi_pulang.min' => 'Durasi pulang tidak boleh negatif.',
        ];
    }
}
