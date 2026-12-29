<?php

namespace App\Services\Akademik;

use App\Models\Alumni;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Carbon\CarbonInterface;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class BukuIndukSiswaService
{
    /**
     * Build the complete structured view data for a student's Buku Induk PDF.
     *
     * @return array<string, mixed>
     */
    public function buildPayload(Student $student): array
    {
        $student->loadMissing([
            'user:id,name,email,avatar',
            'kelas.tingkat',
            'tahunAjaran',
            'enrollments.tahunAjaran',
            'enrollments.kelas.tingkat',
        ]);

        $profile = SchoolProfile::current();
        $alumni = Alumni::query()
            ->where('student_id', $student->id)
            ->orderByDesc('tahun_lulus')
            ->orderByDesc('id')
            ->first();

        $alumniEnrollment = $student->enrollments
            ->firstWhere('status', StudentEnrollment::STATUS_ALUMNI);

        $tahunLulus = $alumni?->tahun_lulus ?? $alumniEnrollment?->tahun_lulus;
        $tanggalLulus = $alumni?->tanggal_lulus ?? $alumniEnrollment?->tanggal_lulus;

        $schoolName = $this->textOrDash(config('school.name', 'SMPN 3 CIPATAT'));
        $schoolNpsn = $this->textOrDash(config('school.npsn'));
        $schoolAddress = $this->textOrDash($profile ? $profile->displayAddress() : config('school.address'));
        $schoolRegion = $this->textOrDash(config('school.dinas_region', 'KABUPATEN BANDUNG BARAT'));

        $logoDataUri = $this->resolveLogoDataUri($profile);
        $photoDataUri = $this->resolveStudentPhotoDataUri($student);

        $rtRw = ($this->isFilled($student->rt) || $this->isFilled($student->rw))
            ? $this->textOrDash($student->rt).' / '.$this->textOrDash($student->rw)
            : '-';

        $ijazahSd = $this->combinePair(
            $this->dateOrNull($student->tanggal_lulus_sd),
            $this->cleanString($student->nomor_sttb)
        );

        $rekeningPenyaluran = $this->combineList([
            $this->cleanString($student->bank),
            $this->cleanString($student->nomor_rekening_bank) ? 'No. Rek: '.$this->cleanString($student->nomor_rekening_bank) : null,
            $this->cleanString($student->rekening_atas_nama) ? 'a.n. '.$this->cleanString($student->rekening_atas_nama) : null,
        ]);

        return [
            'student' => $student,
            'school' => [
                'name' => $schoolName,
                'npsn' => $schoolNpsn,
                'address' => $schoolAddress,
                'region' => $schoolRegion,
                'logo_data_uri' => $logoDataUri,
            ],
            'photo_masuk_data_uri' => $photoDataUri,
            'header' => [
                'nisn' => $this->textOrDash($student->nisn),
                'nipd' => $this->textOrDash($student->nipd),
            ],
            'peserta_didik' => [
                'nama_lengkap' => $this->textOrDash($student->nama),
                'nama_panggilan' => $this->textOrDash($student->nama_panggilan),
                'jenis_kelamin' => $student->jenisKelaminLabel(),
                'ttl' => $this->formatTtl($student->tempat_lahir, $student->tanggal_lahir),
                'nik' => $this->textOrDash($student->nik),
                'no_kk' => $this->textOrDash($student->no_kk),
                'no_akta_lahir' => $this->textOrDash($student->no_registrasi_akta_lahir),
                'agama' => $this->textOrDash($student->agama),
                'kewarganegaraan' => $this->textOrDash($student->kewarganegaraan),
                'anak_ke' => $this->intOrDash($student->anak_ke),
                'jumlah_saudara_kandung' => $this->intOrDash($student->jumlah_saudara_kandung),
                'jumlah_saudara_tiri' => $this->intOrDash($student->jumlah_saudara_tiri),
                'jumlah_saudara_angkat' => $this->intOrDash($student->jumlah_saudara_angkat),
                'status_anak' => $this->textOrDash($student->status_anak),
                'bahasa_sehari_hari' => $this->textOrDash($student->bahasa_sehari_hari),
            ],
            'tempat_tinggal' => [
                'alamat' => $this->textOrDash($student->alamat),
                'rt_rw' => $rtRw,
                'dusun' => $this->textOrDash($student->dusun),
                'kelurahan' => $this->textOrDash($student->kelurahan),
                'kecamatan' => $this->textOrDash($student->kecamatan),
                'kode_pos' => $this->textOrDash($student->kode_pos),
                'no_telepon' => $this->textOrDash($student->no_telepon),
                'email' => $this->textOrDash($student->email ?: $student->user?->email),
                'tinggal_dengan' => $this->textOrDash($student->tinggal_dengan),
                'alat_transportasi' => $this->textOrDash($student->alat_transportasi),
                'jarak_ke_sekolah' => $this->metricOrDash($student->jarak_ke_sekolah_km, 'km'),
            ],
            'kesehatan' => [
                'golongan_darah' => $this->textOrDash($student->golongan_darah),
                'penyakit_pernah_diderita' => $this->textOrDash($student->penyakit_pernah_diderita),
                'kelainan_jasmani' => $this->textOrDash($student->kelainan_jasmani),
                'tinggi_badan' => $this->numberOrDash($student->tinggi_badan_cm),
                'berat_badan' => $this->numberOrDash($student->berat_badan_kg),
                'lingkar_kepala' => $this->metricOrDash($student->lingkar_kepala_cm, 'cm'),
            ],
            'pendidikan' => [
                'tamatan_dari' => $this->textOrDash($student->tamatan_sd_mi),
                'tanggal_dan_nomor_ijazah' => $ijazahSd,
                'tanggal_dan_nomor_stl' => '-',
                'lama_belajar' => $this->textOrDash($student->lama_belajar),
                'pindahan_dari_sekolah' => $this->textOrDash($student->pindahan_dari_sekolah),
                'alasan_pindahan' => $this->textOrDash($student->alasan_pindahan),
                'diterima_kelas' => $this->textOrDash($student->kelas?->nama_kelas),
                'diterima_tingkat' => $this->textOrDash($student->kelas?->tingkat?->nama_tingkat ?? $student->kelas?->tingkat?->kode_tingkat),
                'tanggal_diterima' => $this->dateOrDash($student->tanggal_diterima),
                'tahun_ajaran' => $this->textOrDash($student->tahunAjaran?->nama),
            ],
            'ayah' => [
                'nama' => $this->textOrDash($student->ayah_nama),
                'nik' => $this->textOrDash($student->ayah_nik),
                'ttl' => $this->formatParentTtl($student->ayah_tempat_lahir, $student->ayah_tanggal_lahir, $student->ayah_tahun_lahir),
                'agama' => $this->textOrDash($student->ayah_agama),
                'kewarganegaraan' => '-',
                'pendidikan' => $this->textOrDash($student->ayah_pendidikan),
                'pekerjaan' => $this->textOrDash($student->ayah_pekerjaan),
                'penghasilan' => $this->textOrDash($student->ayah_penghasilan_per_bulan),
                'alamat' => $this->textOrDash($student->ayah_alamat),
                'no_telepon' => $this->textOrDash($student->ayah_no_wa),
                'status_hidup' => $this->formatStatusHidup(
                    $student->ayah_status_hidup,
                    $student->ayah_tahun_meninggal,
                    $student->isFatherStatusLocked()
                ),
            ],
            'ibu' => [
                'nama' => $this->textOrDash($student->ibu_nama),
                'nik' => $this->textOrDash($student->ibu_nik),
                'ttl' => $this->formatParentTtl($student->ibu_tempat_lahir, $student->ibu_tanggal_lahir, $student->ibu_tahun_lahir),
                'agama' => $this->textOrDash($student->ibu_agama),
                'kewarganegaraan' => '-',
                'pendidikan' => $this->textOrDash($student->ibu_pendidikan),
                'pekerjaan' => $this->textOrDash($student->ibu_pekerjaan),
                'penghasilan' => $this->textOrDash($student->ibu_penghasilan_per_bulan),
                'alamat' => $this->textOrDash($student->ibu_alamat),
                'no_telepon' => $this->textOrDash($student->ibu_no_wa),
                'status_hidup' => $this->formatStatusHidup(
                    $student->ibu_status_hidup,
                    $student->ibu_tahun_meninggal,
                    $student->isMotherStatusLocked()
                ),
            ],
            'wali' => [
                'nama' => $this->textOrDash($student->wali_nama),
                'nik' => $this->textOrDash($student->wali_nik),
                'ttl' => $this->formatParentTtl($student->wali_tempat_lahir, $student->wali_tanggal_lahir, $student->wali_tahun_lahir),
                'agama' => $this->textOrDash($student->wali_agama),
                'kewarganegaraan' => $this->textOrDash($student->wali_kewarganegaraan),
                'pendidikan' => $this->textOrDash($student->wali_pendidikan),
                'pekerjaan' => $this->textOrDash($student->wali_pekerjaan),
                'penghasilan' => $this->textOrDash($student->wali_penghasilan_per_bulan),
                'alamat' => $this->textOrDash($student->wali_alamat),
                'no_telepon' => $this->textOrDash($student->wali_no_wa),
            ],
            'kegemaran' => [
                'kesenian' => $this->textOrDash($student->kegemaran_kesenian),
                'olahraga' => $this->textOrDash($student->kegemaran_olahraga),
                'organisasi' => '-',
                'prestasi_1' => $this->textOrDash($student->prestasi_1),
                'prestasi_2' => $this->textOrDash($student->prestasi_2),
                'prestasi_3' => $this->textOrDash($student->prestasi_3),
            ],
            'perkembangan' => [
                'beasiswa_rows' => $this->buildBeasiswaRows($student),
                'kip_status' => $student->penerima_kip ? 'Ya' : ($student->penerima_kip === false ? 'Tidak' : '-'),
                'nomor_kip' => $this->textOrDash($student->nomor_kip),
                'nama_di_kip' => $this->textOrDash($student->nama_di_kip),
                'pip_status' => $student->layak_pip ? 'Ya' : ($student->layak_pip === false ? 'Tidak' : '-'),
                'alasan_layak_pip' => $this->textOrDash($student->alasan_layak_pip),
                'rekening_penyaluran' => $rekeningPenyaluran,
                'riwayat_kelas' => $this->formatRiwayatKelas($student),
                'tanggal_meninggalkan' => '-',
                'alasan_meninggalkan' => '-',
                'lulus_tahun' => $this->intOrDash($tahunLulus),
                'nomor_tanggal_ijazah' => $this->dateOrDash($tanggalLulus),
            ],
            'selesai_pendidikan' => [
                'melanjutkan_ke' => '-',
                'tanggal_mulai_bekerja' => '-',
                'nama_perusahaan' => '-',
                'penghasilan' => '-',
            ],
        ];
    }

    /**
     * Build a clean attachment filename for the student's Buku Induk PDF.
     */
    public function downloadFilename(Student $student): string
    {
        $parts = array_filter([
            'buku-induk',
            $this->cleanString($student->nisn),
            Str::slug($student->nama ?: 'siswa'),
        ]);

        return implode('-', $parts).'.pdf';
    }

    /**
     * Resolve the school logo as a DomPDF-compatible base64 data URI, falling back to an official emblem SVG.
     */
    private function resolveLogoDataUri(?SchoolProfile $profile): string
    {
        if ($profile && $profile->logo && Storage::disk('public')->exists($profile->logo)) {
            $converted = $this->publicDiskImageToDataUri($profile->logo, null, null, true);
            if ($converted !== null) {
                return $converted;
            }
        }

        $fallbackSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" width="120" height="120">'
            .'<polygon points="60,6 111,43 92,108 28,108 9,43" fill="none" stroke="#1e293b" stroke-width="3.2" stroke-linejoin="round"/>'
            .'<polygon points="60,13 104,45 87,101 33,101 16,45" fill="none" stroke="#1e293b" stroke-width="1.2" stroke-linejoin="round"/>'
            .'<path d="M35,84 Q60,76 85,84 L85,90 Q60,82 35,90 Z" fill="none" stroke="#1e293b" stroke-width="2"/>'
            .'<line x1="60" y1="30" x2="60" y2="82" stroke="#1e293b" stroke-width="2.2"/>'
            .'<path d="M60,30 C53,42 53,54 60,64 C67,54 67,42 60,30 Z" fill="none" stroke="#1e293b" stroke-width="2"/>'
            .'<path d="M60,62 C44,58 32,48 28,36 C38,40 48,46 56,56" fill="none" stroke="#1e293b" stroke-width="2"/>'
            .'<path d="M60,62 C76,58 88,48 92,36 C82,40 72,46 64,56" fill="none" stroke="#1e293b" stroke-width="2"/>'
            .'<path d="M56,68 C42,66 31,58 26,48" fill="none" stroke="#1e293b" stroke-width="1.8"/>'
            .'<path d="M64,68 C78,66 89,58 94,48" fill="none" stroke="#1e293b" stroke-width="1.8"/>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($fallbackSvg);
    }

    /**
     * Resolve the student's profile photo cropped to a 3:4 pas foto data URI when present.
     */
    private function resolveStudentPhotoDataUri(Student $student): ?string
    {
        $candidates = array_filter([
            $student->avatar,
            $student->user?->avatar,
        ]);

        foreach ($candidates as $path) {
            if (Storage::disk('public')->exists($path)) {
                $uri = $this->publicDiskImageToDataUri($path, 300, 400, false);
                if ($uri !== null) {
                    return $uri;
                }
            }
        }

        return null;
    }

    /**
     * Convert an image on the public disk into a DomPDF-safe PNG/JPEG base64 data URI.
     */
    private function publicDiskImageToDataUri(string $relativePath, ?int $targetW, ?int $targetH, bool $preserveAlpha): ?string
    {
        $disk = Storage::disk('public');
        $bytes = $disk->get($relativePath);

        if ($bytes === null || $bytes === '') {
            return null;
        }

        if (function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($bytes);

            if ($src instanceof GdImage) {
                $src = $this->normalizeExifOrientation($src, $bytes);
                $srcW = imagesx($src);
                $srcH = imagesy($src);

                if ($srcW > 0 && $srcH > 0) {
                    if ($targetW !== null && $targetH !== null) {
                        $targetRatio = $targetW / $targetH;
                        $srcRatio = $srcW / $srcH;

                        if ($srcRatio > $targetRatio) {
                            $cropH = $srcH;
                            $cropW = (int) round($srcH * $targetRatio);
                            $srcX = (int) floor(($srcW - $cropW) / 2);
                            $srcY = 0;
                        } else {
                            $cropW = $srcW;
                            $cropH = (int) round($srcW / $targetRatio);
                            $srcX = 0;
                            $srcY = (int) floor(($srcH - $cropH) / 2);
                        }

                        $dst = imagecreatetruecolor($targetW, $targetH);
                        if ($dst instanceof GdImage) {
                            $white = imagecolorallocate($dst, 255, 255, 255);
                            imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $white);
                            imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $targetW, $targetH, $cropW, $cropH);

                            ob_start();
                            imagejpeg($dst, null, 90);
                            $jpegBytes = ob_get_clean();
                            unset($src, $dst);

                            if ($jpegBytes !== false && $jpegBytes !== '') {
                                return 'data:image/jpeg;base64,'.base64_encode($jpegBytes);
                            }
                        }
                    } else {
                        $dst = imagecreatetruecolor($srcW, $srcH);
                        if ($dst instanceof GdImage) {
                            if ($preserveAlpha) {
                                imagealphablending($dst, false);
                                imagesavealpha($dst, true);
                                $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
                                imagefilledrectangle($dst, 0, 0, $srcW, $srcH, $transparent);
                                imagecopy($dst, $src, 0, 0, 0, 0, $srcW, $srcH);

                                ob_start();
                                imagepng($dst);
                                $pngBytes = ob_get_clean();
                                unset($src, $dst);

                                if ($pngBytes !== false && $pngBytes !== '') {
                                    return 'data:image/png;base64,'.base64_encode($pngBytes);
                                }
                            }
                        }
                    }
                }

                unset($src);
            }
        }

        $fullPath = $disk->path($relativePath);
        $mime = @mime_content_type($fullPath) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    /**
     * Normalize JPEG orientation using EXIF metadata when present.
     */
    private function normalizeExifOrientation(GdImage $image, string $bytes): GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($bytes, "\xFF\xD8")) {
            return $image;
        }

        try {
            $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
            $orientation = (int) ($exif['Orientation'] ?? 1);

            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };

            if ($angle !== 0) {
                $rotated = imagerotate($image, $angle, 0);
                if ($rotated instanceof GdImage) {
                    return $rotated;
                }
            }
        } catch (\Throwable) {
            // Keep original orientation if EXIF cannot be read.
        }

        return $image;
    }

    /**
     * Build the 3 scholarship/assistance rows displayed under section I.
     *
     * @return list<array{tahun: string, kelas: string, dari: string}>
     */
    private function buildBeasiswaRows(Student $student): array
    {
        $rows = [];
        $tahun = $this->textOrDash($student->tahunAjaran?->nama);
        $kelas = $this->textOrDash($student->kelas?->nama_kelas);

        if ($student->penerima_kip) {
            $kipDetail = 'KIP';
            if ($this->isFilled($student->nomor_kip)) {
                $kipDetail .= ' (No. '.$this->cleanString($student->nomor_kip).')';
            }
            $rows[] = [
                'tahun' => $tahun,
                'kelas' => $kelas,
                'dari' => $kipDetail,
            ];
        }

        if ($student->layak_pip) {
            $pipDetail = 'PIP';
            if ($this->isFilled($student->alasan_layak_pip)) {
                $pipDetail .= ' ('.$this->cleanString($student->alasan_layak_pip).')';
            }
            $rows[] = [
                'tahun' => $tahun,
                'kelas' => $kelas,
                'dari' => $pipDetail,
            ];
        }

        while (count($rows) < 3) {
            $rows[] = [
                'tahun' => '-',
                'kelas' => '-',
                'dari' => '-',
            ];
        }

        return array_slice($rows, 0, 3);
    }

    private function formatRiwayatKelas(Student $student): string
    {
        if ($student->enrollments->isEmpty()) {
            return $this->textOrDash($student->kelas?->nama_kelas);
        }

        $items = $student->enrollments
            ->sortBy(fn (StudentEnrollment $e) => $e->tahunAjaran?->academicYearStart() ?? $e->id)
            ->map(function (StudentEnrollment $enrollment): ?string {
                $tahun = $this->cleanString($enrollment->tahunAjaran?->nama);
                $kelas = $this->cleanString($enrollment->kelas?->nama_kelas);

                if ($tahun === null && $kelas === null) {
                    return null;
                }

                return trim(($tahun ?? '-').': '.($kelas ?? '-'));
            })
            ->filter()
            ->values()
            ->all();

        return $items !== [] ? implode('; ', $items) : '-';
    }

    private function formatTtl(?string $tempat, ?CarbonInterface $tanggal): string
    {
        $cleanTempat = $this->cleanString($tempat);
        $cleanTanggal = $this->dateOrNull($tanggal);

        if ($cleanTempat !== null && $cleanTanggal !== null) {
            return $cleanTempat.', '.$cleanTanggal;
        }

        return $cleanTempat ?? $cleanTanggal ?? '-';
    }

    private function formatParentTtl(?string $tempat, ?CarbonInterface $tanggal, ?int $tahunLahir): string
    {
        $cleanTempat = $this->cleanString($tempat);
        $cleanTanggal = $this->dateOrNull($tanggal) ?? ($tahunLahir !== null ? (string) $tahunLahir : null);

        if ($cleanTempat !== null && $cleanTanggal !== null) {
            return $cleanTempat.', '.$cleanTanggal;
        }

        return $cleanTempat ?? $cleanTanggal ?? '-';
    }

    private function formatStatusHidup(?string $status, ?int $tahunMeninggal, bool $lockedDeceased): string
    {
        $resolved = $lockedDeceased ? 'Meninggal Dunia' : $this->cleanString($status);

        if ($resolved === null) {
            return '-';
        }

        if ($resolved === 'Meninggal Dunia' && $tahunMeninggal !== null) {
            return 'Meninggal Dunia (Tahun '.$tahunMeninggal.')';
        }

        return $resolved;
    }

    private function combinePair(?string $first, ?string $second): string
    {
        if ($first === null && $second === null) {
            return '-';
        }

        return ($first ?? '-').' / '.($second ?? '-');
    }

    /**
     * @param  list<string|null>  $items
     */
    private function combineList(array $items): string
    {
        $filtered = array_values(array_filter($items, fn (?string $v) => $v !== null && $v !== ''));

        return $filtered !== [] ? implode(' / ', $filtered) : '-';
    }

    private function dateOrDash(?CarbonInterface $date): string
    {
        return $this->dateOrNull($date) ?? '-';
    }

    private function dateOrNull(?CarbonInterface $date): ?string
    {
        return $date ? $date->locale('id')->translatedFormat('d F Y') : null;
    }

    private function intOrDash(int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return (string) $value;
    }

    private function numberOrDash(float|int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $formatted = number_format((float) $value, 1, ',', '.');

        return str_ends_with($formatted, ',0') ? substr($formatted, 0, -2) : $formatted;
    }

    private function metricOrDash(float|int|string|null $value, string $unit): string
    {
        $num = $this->numberOrDash($value);

        return $num === '-' ? '-' : $num.' '.$unit;
    }

    private function textOrDash(mixed $value): string
    {
        $cleaned = $this->cleanString($value);

        return $cleaned ?? '-';
    }

    private function cleanString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function isFilled(mixed $value): bool
    {
        return $this->cleanString($value) !== null;
    }
}
