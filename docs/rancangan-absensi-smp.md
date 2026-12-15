# Rancangan Sistem Absensi & Portal Siswa — SMPN 3 Cipatat

> **Status: DISETUJUI (13 Des 2026). Siap masuk Phase 2 (`tasks/plan.md`). Belum ada kode yang ditulis.**
> Versi **0.2** · 12 Des 2026 · Laravel 12.76.0 / PHP 8.5.11 · Tailwind (konfigurasi campuran v3/v4)
>
> **Revisi 0.2:** setuju timezone/locale (Q6); aturan pulang dipertegas + **absensi manual** ditambahkan (Q8); parser QR lama dibuat konfigurabel (Q10); scan pakai POST+CSRF dengan service layer (Q1); **role & tabel `users` tidak disentuh** (Q4/Q5); **jadwal khusus per tanggal/rentang** ditambahkan (Q9); Q2/Q3/Q7/Q11/Q12/Q13 disetujui sesuai usulan.
>
> **Keputusan final 13 Des 2026:** R1 scan POST+CSRF ✓ · R2 manual oleh admin/guru, siswa hanya melihat ✓ · R3 jadwal khusus melekat pada kalender libur ✓ · R4 konflik jadwal khusus → paling spesifik menang, konflik setingkat ditolak ✓. Semua open questions tertutup.
>
> **Koreksi 13 Des 2026 (T12):** scan guru **juga memakai QR kartu**, bukan akun login. Format yang dipakai: `G:<user_id>` (kartu guru akan dibagikan kemudian). Tidak ada kolom baru di `users`; format bisa diganti di `QrCodeParser` bila klien menentukan NIP.
>
> **Koreksi 13 Des 2026 (T12c):** halaman scan ditambah **pemindai QR via kamera** dengan fallback `BarcodeDetector` native dan `@zxing/browser`. Toggle **mirror hanya membalik preview** (frame decode tidak diubah), tersedia **tombol ganti kamera depan/belakang**, dan setelah QR terdeteksi form **langsung dikirim** (duplicate dicegah oleh unique constraint di `absensi`). Input manual tetap tersedia sebagai fallback.

---

## 0. Ringkasan Eksekutif

Membangun sistem absensi siswa & guru dan portal siswa di atas fondasi yang sudah ada (auth, `students`, `kelas`, `tingkat`, portal data diri). Fokus utama: **aturan toleransi yang sudah diperbaiki di proyek SMK sebelumnya dipertahankan persis**, ada **absensi manual** untuk guru & siswa, ada **jadwal khusus** untuk hari ujian/acara tanpa mengubah jadwal harian, dan **tidak ada** fitur "izin keluar sementara ke piket"/auto-kabur serta **tidak ada** jurusan/kejuruan.

Fondasi existing yang dipakai ulang: `User` (role `admin|guru|tendik|siswa` + `hasRole()`), middleware `role`, relasi `User → Student → Kelas → Tingkat`, `StudentDataService::resolveForUser()`, layout Blade + Alpine + toast SweetAlert2, helper XLSX/CSV buatan sendiri.

Yang dibangun dari nol: master tahun ajaran/jadwal/libur/jadwal khusus/pengaturan, tabel `absensi`, scan QR, GPS, absensi manual, koreksi + audit, scheduler auto-alpa, rekap/ekspor, halaman portal siswa.

**Di luar tanggung jawab dokumen ini:** manajemen role/user (`bk`/`ppdb`, flag piket, dll.) — menjadi pekerjaan rekan tim. Tidak ada migrasi yang menyentuh tabel `users`.

---

## 1. Asumsi yang Saya Pakai

| # | Asumsi | Status |
|---|---|---|
| A1 | Aplikasi web; scan dari browser/tablet guru/piket, bukan dari portal siswa | Disetujui (Q1) |
| A2 | Satu baris `absensi` per orang per hari per `mode` (`masuk`/`pulang`) | Disetujui |
| A3 | `rombel` = `kelas` existing (`nama_kelas` "VII A"); filter rombel = `kelas_id`, tingkat = `tingkat_id` | Disetujui (Q13) |
| A4 | Role tidak diubah; tetap `admin\|guru\|tendik\|siswa`. `bk`/`ppdb`/flag piket bukan scope saya | Disetujui (Q4/Q5) |
| A5 | Permission via Laravel Gate bawaan, tanpa Spatie | Disetujui (implisit) |
| A6 | `config/app.php`: timezone `Asia/Jakarta`, locale `id`, faker `id_ID` | **Disetujui (Q6)** |
| A7 | GPS radius berlaku juga untuk guru; guru tidak kena toleransi/auto-alpa | Disetujui (Q11) |
| A8 | **Absensi manual** = input oleh admin/guru piket saat scan tidak mungkin; siswa tidak bisa input. Berlaku untuk subjek siswa **dan** guru | Baru — harap dikonfirmasi |
| A9 | **Jadwal khusus** melekat pada entri `kalender_libur` (bisa satuan/rentang, cakupan seluruh/tingkat/kelas), bukan entitas berdiri sendiri | Baru — harap dikonfirmasi |

---

## 2. Peta Kapabilitas (Phase 0)

| Module id | Tanggung jawab | Depends on |
|---|---|---|
| `fondasi-absensi` | `tahun_ajaran`, `jadwal_harian`, `kalender_libur`, **`jadwal_khusus`**, `pengaturan_absensi`, resolver jadwal, timezone/locale | fondasi existing |
| `scan-absensi` | QR (`S:<NISN>` + pola legacy konfigurabel), toleransi masuk, jendela pulang, GPS, `piket_override` | `fondasi-absensi` |
| `absensi-manual` | Input absensi tanpa scan untuk siswa & guru + alasan wajib + audit | `fondasi-absensi`, `scan-absensi` |
| `auto-alpa` | Scheduler alpa berdasarkan `jam_auto_alpa` hasil resolusi final | `fondasi-absensi`, `scan-absensi` |
| `koreksi-audit` | Koreksi tunggal/massal, `absensi_koreksi_logs`, `absensi_koordinat_manual_logs`, import log | `scan-absensi`, `absensi-manual` |
| `rekap-laporan` | Rekap harian/bulanan/semester/tahun, filter, statistik, PDF & Excel | `scan-absensi`, `koreksi-audit`, `fondasi-absensi` |
| `portal-siswa` | Profil, absensi sendiri, jadwal hari ini (termasuk jadwal khusus), riwayat koreksi | `scan-absensi`, `koreksi-audit` |
| `notifikasi` | Email orang tua (Fase 2) | `scan-absensi`, `koreksi-audit` |

**Build order:** `fondasi-absensi` → `scan-absensi` ‖ `absensi-manual` ‖ `auto-alpa` → `koreksi-audit` → `portal-siswa` ‖ `rekap-laporan` → `notifikasi`.

---

## 3. Objective & Scope

**Objective.** Kehadiran siswa & guru tercatat resmi lewat scan QR dengan aturan waktu deterministik; ada jalur manual & koreksi yang teraudit untuk kasus di luar scan; siswa bisa memantau sendiri tanpa mengubah data resmi.

**MVP (Fase 1):**
- Master `tahun_ajaran` (satu baris per semester), `jadwal_harian` 7 hari, `kalender_libur` (satuan/rentang/parsial), **`jadwal_khusus`**, `pengaturan_absensi`.
- Scan QR siswa & guru (masuk/pulang) + GPS + toleransi + `piket_override` (admin).
- **Absensi manual** untuk siswa & guru dengan alasan wajib.
- Koreksi tunggal + audit (koreksi & koordinat manual); scheduler auto-alpa.
- Portal siswa: hari ini + rekap harian/bulanan + jadwal hari ini + riwayat koreksi.
- Rekap harian/bulanan + Excel. Dashboard existing diisi angka nyata.

**Fase 2:** koreksi massal; rekap semester/tahun ajaran; PDF kop + tanda tangan; statistik kelas/sekolah; notifikasi email orang tua; import absensi + log; pengecualian siswa dari 2FA.

**Out of scope / DILARANG:** izin keluar sementara ke piket, izin keluar & kembali, auto-kabur; jurusan/kejuruan; perubahan role/`users` (milik rekan tim); input data resmi dari portal siswa; perubahan NISN/NIS langsung oleh siswa.

---

## 4. Tech Stack & Konvensi Laravel 12

- Laravel 12.76 / PHP 8.5. `bootstrap/app.php` untuk alias middleware & `->withSchedule()`; FormRequest; Gate di `AppServiceProvider`; queue `database` existing.
- **Scan: POST + CSRF** (Q1). Semua aturan bisnis di `app/Services/Absensi/` agar API/Sanctum bisa ditambahkan kemudian tanpa duplikasi logika. `routes/api.php` **tidak** dibuat di MVP.
- **Gate** `absensi.manual_koordinat` dan `absensi.koreksi` (admin + guru). Tidak ada Spatie, tidak ada kolom baru di `users`.
- **Tailwind:** tetap pakai utilitas yang dipakai UI existing; tidak merapikan campuran v3/v4 sekarang (disetujui).
- **Ikon:** Lucide SVG inline lewat `<x-icon name="..." />`; tanpa emoji; `min-h-11`/`min-w-11`; `rounded-lg`; palet blue-800/slate/emerald/amber.
- **Tanggal:** `Carbon::parse(...)->translatedFormat('d F Y')`, jam `H:i`, locale `id`.

### Perubahan fondasi yang disetujui
1. `config/app.php`: `timezone` → `'Asia/Jakarta'`, `locale` → `'id'`, `faker_locale` → `'id_ID'`.
2. `APP_NAME` → `TU SMPN 3 Cipatat`; isi `SCHOOL_*`.
3. Daftar Gate di `AppServiceProvider`; daftar `absensi:auto-alpa` tiap menit di `bootstrap/app.php`.

---

## 5. Kamus Field — sumber kebenaran tunggal

**Aturan mengikat:** nama field di migration, `$fillable`/casts model, `rules()` FormRequest, dan `name=` di Blade **harus identik**. Perubahan apa pun → dokumen ini diperbarui lebih dulu.

| Field | Tipe | Dipakai di | Catatan |
|---|---|---|---|
| `tahun_ajaran_id` | FK | semua | |
| `semester` | enum `ganjil\|genap` | semua | |
| `hari` | enum 7 hari lowercase | semua | |
| `jam_masuk`, `jam_auto_alpa`, `jam_mulai_pulang` | `time` | semua | |
| `toleransi_terlambat`, `durasi_pulang` | `unsignedInteger` menit | semua | |
| `is_libur` | `boolean` | jadwal harian | |
| `jenis` | enum `satuan\|rentang` | kalender libur | |
| `cakupan` | enum `seluruh\|tingkat\|kelas` | kalender libur | pengganti "parsial" |
| `tipe` | enum `acara\|libur_penuh` | kalender libur | |
| `tanggal_mulai`, `tanggal_selesai` | `date` | kalender libur | satuan → sama |
| `target_tingkat_id`, `target_kelas_id` | FK nullable | kalender libur | sesuai `cakupan` |
| `kalender_libur_id` | FK unique | `jadwal_khusus` | satu override per entri |
| `jam_masuk`, `toleransi_terlambat`, `jam_auto_alpa`, `jam_mulai_pulang`, `durasi_pulang`, `is_libur` (di `jadwal_khusus`) | **nullable** | `jadwal_khusus` | null = pakai jadwal harian |
| `sekolah_latitude`, `sekolah_longitude` | `decimal(10,7)` | pengaturan | |
| `radius_izin_scan` | `unsignedInteger` meter | pengaturan | |
| `tanggal` | `date` | `absensi` | index |
| `student_id`, `user_id` | FK nullable | `absensi` | `user_id` = guru; tepat satu terisi |
| `mode` | enum `masuk\|pulang` | `absensi` | |
| `waktu` | `datetime` | `absensi` | waktu scan / manual / koreksi |
| `status` | enum `hadir\|terlambat\|sakit\|izin\|alpa` | `absensi` | H/T/S/I/A |
| `sumber` | enum `scan\|manual\|koreksi\|scheduler\|import` | `absensi` | default `scan` |
| `piket_override` | `boolean` | `absensi` | default false, **admin saja** |
| `latitude`, `longitude` | `decimal(10,7)` nullable | `absensi` | |
| `koordinat_manual` | `boolean` | `absensi` | default false |
| `keterangan` | `text` nullable | `absensi` | |
| `alasan` | `text` | log & absensi manual | wajib saat `koordinat_manual=1` |
| `hasil` | enum `diterima\|ditolak` | `absensi_koordinat_manual_logs` | default `diterima`, diubah saat penolakan |
| `alasan_penolakan` | `text` nullable | `absensi_koordinat_manual_logs` | pesan penolakan terakhir |
| `ip_address` | `string(45)` nullable | `absensi_koordinat_manual_logs` | |

Status ditampilkan H/T/S/I/A lewat konstanta model, bukan kolom terpisah.

---

## 6. Model Data & Skema Database (usulan)

### 6.1 `tahun_ajaran` (BARU)
`id`, `nama` string(50) unique (`2026/2027 — Ganjil`), `semester` enum, `tanggal_mulai`, `tanggal_selesai` date, `is_active` bool default false.

### 6.2 `jadwal_harian` (BARU)
`id`, `tahun_ajaran_id` FK, `hari` enum 7, `jam_masuk`, `jam_auto_alpa`, `jam_mulai_pulang` time, `toleransi_terlambat`, `durasi_pulang` uint, `is_libur` bool. `unique(tahun_ajaran_id, hari)`.

### 6.3 `kalender_libur` (BARU)
`id`, `tahun_ajaran_id` nullable FK, `jenis`, `cakupan`, `tipe`, `tanggal_mulai`, `tanggal_selesai`, `target_tingkat_id`, `target_kelas_id`, `keterangan`, `created_by`, timestamps.

Pemetaan 3 jenis Anda: **rentang** = `jenis=rentang, cakupan=seluruh`; **satu hari** = `jenis=satuan, cakupan=seluruh`; **parsial** = `cakupan=tingkat|kelas` (boleh satuan/rentang). Tanpa field `jurusan`. Relasi `jadwalKhusus()` (hasOne).

### 6.4 `jadwal_khusus` (BARU — Q9)
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint | PK |
| kalender_libur_id | FK unique cascade | melekat pada entri libur/acara |
| jam_masuk | time nullable | null → pakai jadwal harian |
| toleransi_terlambat | uint nullable | idem |
| jam_auto_alpa | time nullable | idem |
| jam_mulai_pulang | time nullable | idem |
| durasi_pulang | uint nullable | idem |
| is_libur | bool nullable | idem |
| keterangan | text nullable | cth "Ujian tengah semester — pulang 10:00" |
| timestamps | | |

Contoh: entri kalender `tipe=acara`, `jenis=rentang`, 12–14 Mar, cakupan `seluruh`, dengan `jadwal_khusus.jam_mulai_pulang=10:00`, `durasi_pulang=15`. **Jadwal harian tidak diubah.**

### 6.5 `pengaturan_absensi` (BARU — single row, pola `SchoolProfile::current()`)
`sekolah_latitude`, `sekolah_longitude`, `radius_izin_scan`, `updated_by`, timestamps.

### 6.6 `absensi` (BARU — sumber data kehadiran resmi)
`id`, `tanggal`, `student_id` nullable, `user_id` nullable (guru), `mode`, `waktu`, `status`, `sumber`, `piket_override`, `latitude`, `longitude`, `koordinat_manual`, `keterangan`, `created_by`, `updated_by`, timestamps.
Index: `unique(tanggal, student_id, mode)`, `unique(tanggal, user_id, mode)`, `index(tanggal, status)`, `index(student_id, tanggal)`.

### 6.7 `absensi_koreksi_logs` (BARU)
`id`, `absensi_id` FK cascade, `field_diubah`, `nilai_lama`, `nilai_baru`, `alasan`, `aktor_id` FK users, `created_at`. Dipakai **juga** untuk pembuatan absensi manual (`field_diubah='created'`, `nilai_lama=null`).

### 6.8 `absensi_koordinat_manual_logs` (BARU)
`id`, `absensi_id` nullable FK, `user_id` FK, `latitude`, `longitude`, `alasan`, `hasil` enum (`diterima`/`ditolak`) default `diterima`, `alasan_penolakan` nullable, `ip_address` nullable, `created_at`. **Setiap koordinat manual dicatat, termasuk yang ditolak.** Baris dibuat sebelum validasi lanjutan, lalu `absensi_id` diisi setelah absensi tersimpan; bila ada penolakan, `hasil` diubah ke `ditolak` dan `alasan_penolakan` diisi. Nama tabel sesuai permintaan.

### 6.9 `absensi_import_logs` (Fase 2)
`id`, `tahun_ajaran_id` nullable FK, `nama_file`, `jumlah_baris`, `jumlah_berhasil`, `jumlah_gagal`, `aktor_id`, `created_at`.

> **Tidak ada** perubahan pada tabel `users` maupun tabel `roles` (Q4/Q5).

---

## 7. Resolusi Jadwal (BARU — penting untuk Q9)

Satu service `JadwalResolver` dipakai scan, absensi manual, auto-alpa, dan portal. Urutan:

1. Tentukan tanggal + target (siswa → `kelas_id`/`tingkat_id`; guru → tanpa kelas).
2. Cari entri `kalender_libur` yang cocok tanggalnya **dan** cakupannya (kelas > tingkat > seluruh; paling spesifik menang).
3. Jika ada `tipe=libur_penuh` yang cocok → **tidak ada absensi**, scan/manual ditolak (jadwal khusus tidak mengalahkan libur penuh).
4. Jika ada `tipe=acara` + `jadwal_khusus` → pakai override; field yang null jatuh ke `jadwal_harian`.
5. Tanpa entri → `jadwal_harian` untuk hari itu.
6. Tanpa jadwal harian → scan ditolak.
7. **Validasi ulang setelah resolusi:** `jam_auto_alpa >= jam_masuk + toleransi_terlambat`. Override yang melanggar ditolak saat disimpan.

---

## 8. Aturan Bisnis → Success Criteria (teruji)

### 8.1 Toleransi masuk siswa (PALING KRITIS)
`jam_masuk = 07:00`, `toleransi_terlambat = 15`:

| ID | Skenario | Hasil |
|---|---|---|
| T-01 | `waktu <= 07:00` | `hadir` (H) |
| T-02 | `07:00 < waktu <= 07:15` | `terlambat` (T) |
| T-03 | `waktu > 07:15` | **DITOLAK**, pesan persis: `Waktu toleransi habis. Siswa wajib lapor ke piket.` |
| T-04 | T-03 + `piket_override` oleh **admin** | catatan dibuat, `sumber=koreksi`, `piket_override=true`, tercatat di log |
| T-05 | T-03 + `piket_override` oleh guru | **DITOLAK** (khusus admin) |
| T-06 | Tanpa status H/T/I/S sampai `jam_auto_alpa` | scheduler → `alpa`, `sumber=scheduler` |
| T-07 | `jam_auto_alpa < jam_masuk + toleransi` | validasi gagal, tidak tersimpan |
| T-08 | `jam_auto_alpa = 07:15` (batas minimal) | valid |

**Rumus tunggal** (satu service, dipakai scan & manual & koreksi):
```
batas = jam_masuk + toleransi_terlambat (menit)
waktu <= jam_masuk   → hadir
waktu <= batas       → terlambat
selain itu           → ditolak (kecuali piketOverride admin, atau absensi manual ber-izin)
```

### 8.2 Pulang — dipertegas (Q8)
`jam_mulai_pulang = 15:00`, `durasi_pulang = 30` → jendela **15:00–15:30**.

| ID | Skenario | Hasil |
|---|---|---|
| P-01 | 15:00–15:30 | `hadir`, `mode=pulang` |
| P-02 | 14:59 (sebelum jendela) | ditolak → koreksi/manual |
| P-03 | 15:31 (lewat jendela) | ditolak → koreksi/manual |
| P-04 | jadwal khusus `jam_mulai_pulang=10:00, durasi=15` | jendela 10:00–10:15; 10:20 ditolak |

### 8.3 Jadwal & kalender (termasuk Q9)
| ID | Skenario | Hasil |
|---|---|---|
| L-01 | tidak ada `jadwal_harian` | ditolak |
| L-02 | `is_libur=true` | ditolak |
| L-03 | libur penuh seluruh sekolah | ditolak, **meski ada jadwal khusus** |
| L-04 | libur parsial tingkat VII, siswa VII A | ditolak |
| L-05 | libur parsial tingkat VII, siswa VIII A | diperbolehkan |
| L-06 | libur parsial kelas VII A, siswa VII B | diperbolehkan |
| U-01 | `tipe=acara` + jadwal khusus jam masuk 06:30 | scan 06:30 → hadir (jadwal harian tidak diubah) |
| U-02 | jadwal khusus hanya `jam_mulai_pulang`, field lain null | field lain → jadwal harian |
| U-03 | jadwal khusus parsial kelas VII A | VII B tetap pakai jadwal harian |
| U-04 | override melanggar `jam_auto_alpa >= jam_masuk + toleransi` | ditolak saat simpan |

### 8.4 Absensi manual (BARU — Q8)
| ID | Skenario | Hasil |
|---|---|---|
| M-01 | admin/guru input manual siswa tanpa scan | dibuat, `sumber=manual`, `alasan` wajib, log `field_diubah=created` |
| M-02 | admin/guru input manual guru | dibuat, status **tidak boleh `terlambat`** |
| M-03 | input manual tanpa `alasan` | ditolak validasi |
| M-04 | siswa mengakses endpoint manual | 403 (Gate) |
| M-05 | manual untuk (tanggal, target, mode) yang sudah ada | dialihkan ke alur **koreksi**, bukan duplikat |
| M-06 | manual setelah lewat jendela/batas | diperbolehkan oleh admin/guru piket (inilah jalur "lapor ke piket") |

### 8.5 GPS & QR
| ID | Skenario | Hasil |
|---|---|---|
| G-01 | haversine <= radius | diperbolehkan |
| G-02 | haversine > radius | ditolak |
| G-03 | koordinat manual tanpa `absensi.manual_koordinat` | 403 |
| G-04 | koordinat manual dengan permission | diperbolehkan + log |
| G-05 | koordinat manual ditolak karena sebab lain | tetap dicatat |
| Q-01 | QR `S:0135482910` | dipetakan ke `Student.nisn` |
| Q-02 | QR legacy cocok dengan regex di `config/absensi.php` | dipetakan ke NISN |
| Q-03 | QR legacy belum terisi / format tak dikenal | ditolak: `Format QR tidak dikenali. Lapor ke piket.` + log aplikasi |
| Q-04 | NISN tidak ditemukan/duplikat | ditolak dengan pesan jelas |
| Q-05 | guru scan QR `G:<user_id>` pukul 08:30 | `hadir`, tanpa toleransi/alpa/kabur |
| Q-06 | koreksi siswa → `terlambat` | diperbolehkan |
| Q-07 | koreksi guru → `terlambat` | ditolak validasi |

---

## 9. Rute (POST + CSRF)

**Admin** (`role:admin`, prefix `admin`, name `admin.`)
`resource tahun_ajaran`, `resource jadwal_harian`, `resource kalender_libur`, `resource jadwal_khusus` (nested), `GET|PUT pengaturan-absensi`, `GET absensi`, `GET absensi/rekap`, `GET absensi/export-excel`, `GET absensi/export-pdf`, `POST absensi/manual`, `PUT absensi/{absensi}/koreksi`, `POST absensi/koreksi-massal` (Fase 2), `GET absensi/log`.

**Guru** (`role:guru`)
`GET guru/absensi` (scan + ringkasan), `POST guru/absensi/scan`, `POST guru/absensi/manual`, `PUT guru/absensi/{absensi}/koreksi`.

**Siswa** (`role:siswa`)
`GET siswa/absensi`, `GET siswa/absensi/riwayat-koreksi`, `GET siswa/absensi/jadwal-hari-ini`. **Tidak ada** rute scan/manual.

Scheduler: `php artisan absensi:auto-alpa` via `schedule:run` tiap menit, queue `absensi`.

---

## 10. Role, Gate & Audit

| Aksi | admin | guru | siswa | tendik |
|---|---|---|---|---|
| Scan masuk/pulang | ✓ | ✓ | ✗ | ✗ |
| **Absensi manual** (siswa & guru) | ✓ | ✓ | ✗ | ✗ |
| Koreksi status/waktu | ✓ | ✓ (Gate) | ✗ | ✗ |
| `piketOverride` setelah batas | ✓ | ✗ | ✗ | ✗ |
| Koordinat manual | ✓ | ✓ jika Gate | ✗ | ✗ |
| Rekap sekolah / terbatas kelas | ✓ | kelasnya | diri sendiri | ✗ |
| Ubah role / data `users` | ✗ (rekan tim) | ✗ | ✗ | ✗ |

Audit: koreksi & manual → `absensi_koreksi_logs`; koordinat manual → `absensi_koordinat_manual_logs`; impor → `absensi_import_logs`; QR tak dikenal → log aplikasi. Notifikasi email → `notifikasi_kehadiran_logs`.

**B7 (2FA) — ditunda:** proyek belum memiliki 2FA, dan manajemen role menjadi tanggung jawab rekan tim. Saat 2FA ditambahkan, role `siswa` **wajib dikecualikan** dari 2FA (portal siswa dipakai siswa, termasuk perangkat bersama), sedangkan `admin`/`guru` mengikuti kebijakan 2FA normal. Tidak ada perubahan kode absensi yang diperlukan untuk ini.

---

## 11. Portal Siswa & UI

Halaman `siswa.absensi`: kartu status hari ini (H/T/S/I/A + jam masuk/pulang), **jadwal hari ini (sudah termasuk jadwal khusus)**, tabel rekap harian/bulanan, tautan riwayat koreksi. Bukan input data resmi; perubahan NISN/NIS hanya lewat pengajuan yang disetujui admin. Pakai partial `_tabs` existing. Lucide inline, tanpa emoji, `min-h-11`, `rounded-lg`, `translatedFormat('d F Y')`.

---

## 12. Rekap, Laporan & Ekspor

Periode harian/bulanan (MVP), semester/tahun ajaran (**B2 selesai**). Filter `tahun_ajaran_id`, `semester`, `tingkat_id`, `kelas_id`, rentang `tanggal_mulai`/`tanggal_selesai`, `status`. Eager load `student.kelas.tingkat`, dilarang N+1. Ringkasan H/T/S/I/A per kelas & sekolah + persentase.

**Asumsi B2:** karena `absensi` tidak menyimpan `tahun_ajaran_id`/`semester`, filter tahun ajaran memakai rentang `tanggal_mulai`–`tanggal_selesai` dari master, sedangkan filter semester memakai rentang bulan: ganjil = Juli–Desember, genap = Januari–Juni. Jika klien memakai kalender semester lain, sesuaikan `RekapService`. Excel: perpanjang `StudentSpreadsheetHelper` (Q2). PDF: `barryvdh/laravel-dompdf` (Q3), kop `config('school')` + tanda tangan `SchoolProfile::current()`.

---

## 13. Strategi Testing

| Level | Fokus | Target |
|---|---|---|
| Unit | T-01…T-08, P-01…P-04, L-01…L-06, U-01…U-04, M-01…M-06, G-01…G-05, Q-01…Q-07 | **100% cabang** toleransi, jendela pulang, haversine, resolver jadwal |
| Feature | scan per role, pesan T-03 persis, override, manual, koreksi guru vs siswa, audit, akses portal | ≥80% modul baru |
| Scheduler | `Carbon::setTestNow()` + `Artisan::call('absensi:auto-alpa')` | 100% auto-alpa |
| Regresi | tidak ada rute/tabel izin keluar & auto-kabur; tidak ada `jurusan`; tidak ada migrasi ke `users` | test statis |

Red → green untuk setiap perubahan aturan toleransi.

---

## 14. Commands

```
Dev:        php artisan serve ; npm run dev
Build:      npm run build
Migrate:    php artisan migrate
Seed:       php artisan db:seed
Test:       php artisan test
Test fokus: php artisan test --filter=AbsensiToleransiTest
Lint:       vendor/bin/pint
Schedule:   php artisan schedule:run
Queue:      php artisan queue:work --queue=absensi
Auto-alpa:  php artisan absensi:auto-alpa
```

---

## 15. Project Structure yang ditambahkan

```
app/Models/            Absensi, TahunAjaran, JadwalHarian, KalenderLibur, JadwalKhusus,
                       PengaturanAbsensi, AbsensiKoreksiLog, AbsensiKoordinatManualLog, AbsensiImportLog
app/Http/Controllers/Absensi/  ScanController, ManualAbsensiController, KoreksiController,
                       RekapController, PengaturanController, TahunAjaranController,
                       JadwalHarianController, KalenderLiburController, JadwalKhususController
app/Http/Requests/Absensi/    ScanRequest, ManualAbsensiRequest, KoreksiRequest,
                       JadwalHarianRequest, KalenderLiburRequest, JadwalKhususRequest, RekapRequest
app/Services/Absensi/  AbsensiToleransiService, JadwalResolver, QrCodeParser,
                       GeoLocationService, AutoAlpaService, RekapService
app/Console/Commands/  AutoAlpaCommand
config/absensi.php     qr_legacy_patterns (diisi saat contoh QR tersedia)
database/migrations/   9 migrasi baru (TANPA menyentuh users)
resources/views/absensi/{admin,guru,siswa,partials}/
```

---

## 16. Code Style (ilustrasi)

```php
final class AbsensiToleransiService
{
    public function evaluasi(string $jamMasuk, int $toleransi, Carbon $waktu): string
    {
        $awal = Carbon::parse($jamMasuk);
        $batas = $awal->copy()->addMinutes($toleransi);

        return match (true) {
            $waktu->lessThanOrEqualTo($awal)  => 'hadir',
            $waktu->lessThanOrEqualTo($batas) => 'terlambat',
            default                           => 'ditolak',
        };
    }
}
```

```blade
<input type="time" name="jam_masuk" value="{{ old('jam_masuk') }}">
<input type="number" name="toleransi_terlambat" min="0" value="{{ old('toleransi_terlambat') }}">
```

---

## 17. Boundaries

- **Always:** kamus field (§5); audit koreksi/manual/koordinat/impor; eager load; `translatedFormat`; timezone `Asia/Jakarta`; resolver jadwal tunggal; pesan T-03 persis.
- **Ask first:** dependency baru; perubahan skema setelah review; penambahan `routes/api.php`/Sanctum; format QR legacy; konflik precedence jadwal khusus.
- **Never:** izin keluar sementara & auto-kabur; jurusan/kejuruan; **menyentuh tabel `users` / manajemen role**; siswa input absensi manual/data resmi; koordinat manual tanpa log; emoji; N+1.

---

## 18. Roadmap

**MVP:** fondasi (timezone, tahun ajaran, jadwal harian, kalender libur, **jadwal khusus**, pengaturan) → scan + GPS + toleransi + override → **absensi manual** → koreksi + log + auto-alpa → portal siswa + halaman scan guru → rekap harian/bulanan + Excel + dashboard nyata.

**Fase 2:** koreksi massal; rekap semester/tahun; PDF kop+tanda tangan; statistik; email orang tua; impor + log; pengecualian siswa dari 2FA.

---

## 19. Open Questions tersisa

| # | Pertanyaan | Usulan / status |
|---|---|---|
| R1 | Scan POST+CSRF dikonfirmasi? | **Rekomendasi: ya** (§4). API menyusul jika perlu perangkat khusus |
| R2 | Absensi manual: input oleh admin & guru, siswa hanya melihat — benar? | Usulan A8 |
| R3 | Jadwal khusus melekat pada entri kalender (A9), bukan tabel mandiri — benar? | Usulan A9 |
| R4 | Jika dua entri `acara` dengan jadwal khusus bentrok di tanggal yang sama, mana menang? | Usulan: paling spesifik (kelas > tingkat > seluruh), lalu yang terbaru; konflik setingkat → tolak & minta admin |
| R5 | Format QR kartu lama | Tidak menghalangi MVP; isi `config/absensi.php` saat contoh didapat (Q-03) |
| R6 | `tipe=acara` tanpa jadwal khusus | Tetap pakai jam jadwal harian (sesuai jawaban Anda) |

> Q2, Q3, Q7, Q11, Q12, Q13 dan Q6 dinyatakan **setuju**. Q4/Q5 diserahkan ke rekan tim. Q8, Q9, Q10, Q1 sudah diintegrasikan di atas.

---

### Langkah berikutnya

Silakan review revisi 0.2 ini. Setelah disetujui, saya lanjut ke **Phase 2: `tasks/plan.md`** — bukan sekarang. **Belum ada kode yang ditulis.**
