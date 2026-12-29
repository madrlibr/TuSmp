<?php

namespace App\Http\Requests\Absensi;

use App\Models\AbsensiGuruSlot;
use App\Services\Absensi\AbsensiMandiriGuruService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AbsensiMandiriGuruRequest extends FormRequest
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
            'cakupan' => ['required', Rule::in([
                AbsensiMandiriGuruService::CAKUPAN_HARIAN,
                AbsensiMandiriGuruService::CAKUPAN_SLOT,
            ])],
            'status' => ['required', Rule::in([
                AbsensiGuruSlot::STATUS_SAKIT,
                AbsensiGuruSlot::STATUS_IZIN,
            ])],
            'jam_pelajaran_id' => [
                'nullable',
                'integer',
                'exists:jam_pelajaran,id',
                'required_if:cakupan,slot',
                'prohibited_if:cakupan,harian',
            ],
            'alasan' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cakupan.required' => 'Cakupan absen wajib dipilih.',
            'status.required' => 'Status absen wajib dipilih.',
            'jam_pelajaran_id.required_if' => 'Jam pelajaran wajib dipilih.',
            'alasan.required' => 'Alasan sakit atau izin wajib diisi.',
        ];
    }
}
