<?php

namespace App\Http\Requests\Absensi;

use Illuminate\Foundation\Http\FormRequest;

class PengaturanLokasiRequest extends FormRequest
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
            'sekolah_latitude' => ['required', 'numeric', 'between:-90,90'],
            'sekolah_longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_izin_scan' => ['required', 'integer', 'min:1', 'max:10000'],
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
            'sekolah_latitude.required' => 'Latitude sekolah wajib diisi.',
            'sekolah_latitude.numeric' => 'Latitude sekolah harus berupa angka.',
            'sekolah_latitude.between' => 'Latitude sekolah harus antara -90 dan 90.',
            'sekolah_longitude.required' => 'Longitude sekolah wajib diisi.',
            'sekolah_longitude.numeric' => 'Longitude sekolah harus berupa angka.',
            'sekolah_longitude.between' => 'Longitude sekolah harus antara -180 dan 180.',
            'radius_izin_scan.required' => 'Radius izin scan wajib diisi.',
            'radius_izin_scan.integer' => 'Radius izin scan harus berupa bilangan bulat.',
            'radius_izin_scan.min' => 'Radius izin scan minimal 1 meter.',
            'radius_izin_scan.max' => 'Radius izin scan maksimal 10000 meter.',
        ];
    }
}
