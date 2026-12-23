# Implementation Plan: Sistem Absensi & Portal Siswa SMP — MVP

## Overview

Mengimplementasikan rancangan yang sudah disetujui di `docs/rancangan-absensi-smp.md` (v0.2, 13 Des 2026). Rencana ini hanya mencakup **MVP (Fase 1)**. Fase 2 tercantum sebagai backlog di bawah. Dokumen ini **bukan kode** — implementasi dimulai setelah rencana ini disetujui.

** Urutan build:** fondasi & master → resolver jadwal → scan + GPS + QR → absensi manual + koreksi + auto-alpa → portal siswa + rekap/Excel → dashboard nyata.

## Sumber kebenaran

- `docs/rancangan-absensi-smp.md` v0.2 — kamus field (§5), skema (§6), resolver (§7), success criteria (§8), rute (§9), gate (§10), keputusan final (§19).
- Jika ada konflik antara dokumen ini dan spec, **spec yang menang**; perbarui spec dulu.

## Architecture Decisions

1. **POST + CSRF** untuk scan (R1 disetujui). Semua aturan bisnis di `app/Services/Absensi/` — API/Sanctum bisa ditambahkan kemudian tanpa menyalin logika.
2. **Satu resolver jadwal** (`JadwalResolver`) dipakai scan, manual, auto-alpa, portal, rekap. Urutan: libur penuh → jadwal khusus (paling spesifik; konflik setingkat ditolak, R4) → jadwal harian → tolak.
3. **Satu baris `absensi` per (tanggal, target, mode)**. Status harian untuk rekap diambil dari `mode=masuk`.
4. **Satu tabel audit koreksi** (`absensi_koreksi_logs`) dipakai untuk koreksi **dan** pembuatan manual (`field_diubah='created'`). Koordinat manual punya tabel sendiri sesuai nama yang diminta klien.
5. **Gate bawaan Laravel**, bukan Spatie. **Tidak ada migrasi yang menyentuh `users`/role** (Q4/Q5 — milik rekan tim).
6. **Tidak ada `routes/api.php`** di MVP. Tidak ada paket PDF/Excel baru di MVP (Excel memakai `StudentSpreadsheetHelper` existing).
7. **Timezone `Asia/Jakarta`, locale `id`** diset di awal (T1) sebelum logika waktu apa pun ditulis.

## Dependency Graph

```
T1 (config + Gate)
 ├── T2 (tahun_ajaran + jadwal_harian: schema/model)
 │    ├── T5 (JadwalResolver)
 │    ├── T6 (CRUD tahun_ajaran) ──> T7 (CRUD jadwal_harian)
 │    └── T8 (CRUD kalender_libur + jadwal_khusus)
 ├── T3 (kalender_libur + jadwal_khusus: schema/model) ──> T8
 ├── T4 (pengaturan_absensi + seeder)
 ├── T9 (QrCodeParser + GeoLocationService)
 └── T10 (AbsensiToleransiService)

T11 (absensi + log: schema/model)
 ├── T12 (scan endpoint) ──> T13 (koordinat manual)
 │                        ├──> T14 (absensi manual) ──> T15 (koreksi)
 │                        ├──> T16 (auto-alpa)
 │                        ├──> T17 (portal siswa)
 │                        └──> T18 (rekap) ──> T19 (Excel) ──> T20/T21 (dashboard)
 └── T15

T5 ──> T12, T16, T17, T18
T9 + T10 ──> T12
```

## Task List

### Phase 1 — Fondasi & Master

**T1 — Konfigurasi waktu, QR & Gate** · `S`
- Deskripsi: Set timezone/locale, siapkan `config/absensi.php` (pola QR legacy kosong), daftarkan Gate `absensi.manual_koordinat` & `absensi.koreksi`, dan APP_NAME/SCHOOL_* di `.env.example`.
- Acceptance:
  - [ ] `config('app.timezone') === 'Asia/Jakarta'` dan `app()->getLocale() === 'id'`.
  - [ ] `config('absensi.qr_legacy_patterns')` berupa array kosong.
  - [ ] `Gate::has('absensi.koreksi')` dan `Gate::has('absensi.manual_koordinat')` true.
- Verification: `php artisan test --filter=KonfigurasiAbsensiTest`; `php artisan config:clear` tanpa error.
- Dependencies: None
- Files: `config/app.php`, `config/absensi.php` (baru), `app/Providers/AppServiceProvider.php`, `.env.example`
- Scope: S (4 file)

**T2 — Skema & model `tahun_ajaran` + `jadwal_harian`** · `M`
- Acceptance:
  - [ ] Kedua tabel ter-migrate dengan kolom persis sesuai kamus field §5; `unique(tahun_ajaran_id, hari)` aktif.
  - [ ] Model punya casts `time`/`boolean`/`unsignedInteger` dan relasi `kelas()` / `students()` sesuai kebutuhan resolver.
  - [ ] Constraint `jam_auto_alpa >= jam_masuk + toleransi` divalidasi di FormRequest (dipakai T7).
- Verification: `php artisan migrate:fresh --seed` sukses; `php artisan test --filter=MasterJadwalTest`.
- Dependencies: T1
- Files: 2 migrasi baru, `app/Models/TahunAjaran.php`, `app/Models/JadwalHarian.php`, `tests/Feature/Admin/MasterJadwalTest.php`
- Scope: M (5 file)

**T3 — Skema & model `kalender_libur` + `jadwal_khusus`** · `M`
- Acceptance:
  - [ ] `cakupan=tingkat|kelas` mewajibkan `target_*_id`; `jenis=satuan` menyamakan `tanggal_mulai`/`tanggal_selesai`.
  - [ ] `jadwal_khusus.kalender_libur_id` unique & cascade; semua field override nullable.
  - [ ] Relasi `KalenderLibur::jadwalKhusus()` dan inverse tersedia.
- Verification: `php artisan test --filter=KalenderLiburSchemaTest`.
- Dependencies: T1
- Files: 2 migrasi baru, `app/Models/KalenderLibur.php`, `app/Models/JadwalKhusus.php`, `tests/Feature/Admin/KalenderLiburSchemaTest.php`
- Scope: M (5 file)

**T4 — `pengaturan_absensi` + seeder master** · `S`
- Acceptance:
  - [ ] Single row `PengaturanAbsensi::current()` mengikuti pola `SchoolProfile::current()`.
  - [ ] Seeder isi 1 tahun ajaran aktif (semester ganjil), 7 hari jadwal (Senin–Jumat jam 07:00, toleransi 15, auto-alpa 07:45, pulang 15:00/30 menit; Sabtu–Minggu `is_libur`), koordinat & radius sekolah contoh.
- Verification: `php artisan db:seed` dua kali tidak duplikat; `php artisan test --filter=PengaturanAbsensiTest`.
- Dependencies: T2, T3
- Files: 1 migrasi, `app/Models/PengaturanAbsensi.php`, update `database/seeders/DatabaseSeeder.php`, `tests/Feature/Admin/PengaturanAbsensiTest.php`
- Scope: S (4 file)

**Checkpoint A — setelah T1–T4**
- [ ] `php artisan test` seluruh suite hijau (termasuk test existing — timezone baru tidak merusak).
- [ ] `php artisan migrate:fresh --seed` sukses dari kosong.
- [ ] Nama kolom di migrasi == kamus field §5 (review manual cepat).
- [ ] **Review dengan manusia sebelum lanjut.**

**T5 — `JadwalResolver` + aturan konflik (R4)** · `M`
- Acceptance:
  - [ ] Urutan resolusi: `libur_penuh` menang → jadwal khusus paling spesifik (kelas > tingkat > seluruh) → jadwal harian → null.
  - [ ] Konflik dua override setingkat → melempar `JadwalBentrokException` (sesuai R4).
  - [ ] Validasi ulang pasca-resolusi: `jam_auto_alpa >= jam_masuk + toleransi`.
  - [ ] Field override null jatuh ke jadwal harian (U-02).
- Verification: `php artisan test --filter=JadwalResolverTest` (L-03, U-01…U-04, R4).
- Dependencies: T2, T3
- Files: `app/Services/Absensi/JadwalResolver.php`, `app/Exceptions/JadwalBentrokException.php`, `tests/Unit/Absensi/JadwalResolverTest.php`
- Scope: M (3 file)

**T6 — CRUD `tahun_ajaran` (UI admin)** · `M`
- Acceptance: daftar, tambah, ubah, hapus, aktifkan satu tahun ajaran; validasi `nama` unique & rentang tanggal; tampilan mobile-first, `name=` identik dengan kamus field.
- Verification: `php artisan test --filter=TahunAjaranCrudTest`; manual klik di `/admin/tahun-ajaran`.
- Dependencies: T2
- Files: `app/Http/Controllers/Absensi/TahunAjaranController.php`, `app/Http/Requests/Absensi/TahunAjaranRequest.php`, `routes/web.php`, `resources/views/absensi/admin/tahun_ajaran/index.blade.php`, `tests/Feature/Admin/TahunAjaranCrudTest.php`
- Scope: M (5 file, routes sekaligus mendaftar master lain)

**T7 — CRUD `jadwal_harian` (UI admin)** · `S`
- Acceptance: 7 baris per tahun ajaran; validasi T-07; `is_libur` tersimpan; `name=` sesuai kamus field.
- Verification: `php artisan test --filter=JadwalHarianCrudTest`.
- Dependencies: T6, T2
- Files: `app/Http/Controllers/Absensi/JadwalHarianController.php`, `app/Http/Requests/Absensi/JadwalHarianRequest.php`, `resources/views/absensi/admin/jadwal_harian/index.blade.php`, `tests/Feature/Admin/JadwalHarianCrudTest.php`
- Scope: S (4 file)

**T8 — CRUD `kalender_libur` + `jadwal_khusus` (UI admin)** · `M`
- Acceptance: buat entri satuan/rentang + cakupan seluruh/tingkat/kelas + tipe acara/libur_penuh; tambah override jam khusus pada entri `acara`; konflik R4 ditampilkan sebagai error; tidak ada opsi jurusan.
- Verification: `php artisan test --filter=KalenderLiburCrudTest` (L-04…L-06, U-01, R4).
- Dependencies: T3, T6
- Files: `app/Http/Controllers/Absensi/KalenderLiburController.php`, `app/Http/Requests/Absensi/KalenderLiburRequest.php`, `app/Http/Requests/Absensi/JadwalKhususRequest.php`, `resources/views/absensi/admin/kalender_libur/index.blade.php`, `tests/Feature/Admin/KalenderLiburCrudTest.php`
- Scope: M (5 file)

**T9 — `QrCodeParser` + `GeoLocationService`** · `S`
- Acceptance: `S:<NISN>` → nisn; pola regex legacy dari config → nisn; payload tak dikenal → `Format QR tidak dikenali. Lapor ke piket.` + log; haversine benar pada batas radius (G-01/G-02).
- Verification: `php artisan test --filter=QrDanGeoTest` (Q-01…Q-04, G-01…G-02).
- Dependencies: T1
- Files: `app/Services/Absensi/QrCodeParser.php`, `app/Services/Absensi/GeoLocationService.php`, `tests/Unit/Absensi/QrDanGeoTest.php`
- Scope: S (3 file)

**T10 — `AbsensiToleransiService`** · `S`
- Acceptance: rumus T-01…T-08 persis; fungsi tunggal dipanggil scan & manual & koreksi; batas inklusif benar.
- Verification: `php artisan test --filter=AbsensiToleransiTest` — **100% cabang**.
- Dependencies: T1
- Files: `app/Services/Absensi/AbsensiToleransiService.php`, `tests/Unit/Absensi/AbsensiToleransiTest.php`
- Scope: S (2 file)

**Checkpoint B — setelah T5–T10**
- [ ] Semua test hijau, termasuk resolver konflik & toleransi 100% cabang.
- [ ] Alur master bisa dipakai: buat tahun ajaran → jadwal → kalender + jadwal khusus.
- [ ] **Review dengan manusia sebelum lanjut.**

### Phase 2 — Scan (inti)

**T11 — Skema & model `absensi` + `absensi_koreksi_logs`** · `M`
- Acceptance:
  - [ ] Kolom sesuai §6.6/§6.7; `sumber` termasuk `manual`.
  - [ ] Unique `(tanggal, student_id, mode)` dan `(tanggal, user_id, mode)` berlaku pada SQLite (test NULL duplication).
  - [ ] Model `Absensi` punya konstanta status, relasi `student`/`guru`, cast `datetime`/`boolean`.
- Verification: `php artisan migrate:fresh` + `php artisan test --filter=AbsensiSchemaTest`.
- Dependencies: None (FK ke tabel existing)
- Files: 2 migrasi, `app/Models/Absensi.php`, `app/Models/AbsensiKoreksiLog.php`, `tests/Feature/Admin/AbsensiSchemaTest.php`
- Scope: M (5 file)

**T12 — Endpoint scan siswa & guru** · `M`
- Acceptance:
  - [ ] POST+CSRF, role admin/guru; siswa 403.
  - [ ] QR → NISN → siswa; guru scan langsung `hadir` tanpa toleransi (Q-05).
  - [ ] T-01…T-05 (termasuk pesan T-03 persis & override admin), P-01…P-04, L-01…L-06, G-01/G-02.
  - [ ] Eager load relasi; tidak N+1 (assert query count).
- Verification: `php artisan test --filter=ScanAbsensiTest`; manual scan dengan kartu uji.
- Dependencies: T5, T9, T10, T11
- Files: `app/Http/Controllers/Absensi/ScanController.php`, `app/Http/Requests/Absensi/ScanRequest.php`, `routes/web.php`, `resources/views/absensi/guru/scan.blade.php`, `tests/Feature/Guru/ScanAbsensiTest.php`
- Scope: M (5 file)

**T13 — Koordinat manual + `absensi_koordinat_manual_logs`** · `M`
- Acceptance: G-03/G-04/G-05; koordinat manual hanya dengan Gate; **setiap submit tercatat termasuk yang ditolak**; `koordinat_manual=true` di baris absensi.
- Verification: `php artisan test --filter=KoordinatManualTest`.
- Dependencies: T11, T12
- Files: 1 migrasi, `app/Http/Requests/Absensi/KoordinatManualRequest.php`, update `ScanController.php`, `tests/Feature/Guru/KoordinatManualTest.php`
- Scope: M (4 file)

**T12c — Pemindai QR via kamera** · `M`
- Deskripsi: Tambah preview kamera pada halaman scan dengan `BarcodeDetector` native + fallback `@zxing/browser`, toggle mirror preview, ganti kamera depan/belakang, dan auto-submit sekali setelah QR terbaca. Input manual tetap dipertahankan.
- Acceptance:
  - [ ] Video preview, tombol Mirror, dan tombol Ganti Kamera hadir serta berubah state.
  - [ ] QR terbaca mengisi `kode_qr`, menyesuaikan `jenis` dari prefix `S:`/`G:`, lalu mengirim form sekali.
  - [ ] Mirror hanya CSS pada video, tidak mengubah frame yang didekode.
  - [ ] Kamera gagal/permission ditolak menampilkan pesan; fallback input manual tetap bekerja.
- Verification: `php artisan test --filter=ScanKameraTest`; `npm run build`; cek browser untuk kontrol & konsol (kamera fisik tidak tersedia di lingkungan otomatis).
- Dependencies: T12
- Files: `resources/js/scan-kamera.js`, `resources/js/app.js`, `resources/views/absensi/guru/scan.blade.php`, `package.json`, `tests/Feature/Guru/ScanKameraTest.php`
- Scope: M (5 file, belum termasuk `package-lock.json` yang dihasilkan npm)

**Checkpoint C — setelah T11–T13 dan T12c**
- [ ] Scan masuk/pulang siswa & guru bekerja end-to-end di browser (POST+CSRF).
- [ ] Pesan penolakan T-03 persis; override admin & GPS terverifikasi.
- [ ] **Review dengan manusia sebelum lanjut.**

### Phase 3 — Manual, Koreksi, Auto-alpa

**T14 — Absensi manual (siswa & guru)** · `M`
- Acceptance: M-01…M-06; input oleh admin/guru (R2), siswa 403; `alasan` wajib; `sumber=manual`; status guru tidak boleh `terlambat`; existing record dialihkan ke koreksi (M-05); log `field_diubah=created`.
- Verification: `php artisan test --filter=AbsensiManualTest`.
- Dependencies: T11, T12
- Files: `app/Http/Controllers/Absensi/ManualAbsensiController.php`, `app/Http/Requests/Absensi/ManualAbsensiRequest.php`, `resources/views/absensi/admin/manual.blade.php`, `routes/web.php`, `tests/Feature/Admin/AbsensiManualTest.php`
- Scope: M (5 file)

**T15 — Koreksi tunggal + audit** · `M`
- Acceptance: Q-06/Q-07 (guru tidak bisa `terlambat`); semua perubahan status/waktu tercatat di `absensi_koreksi_logs` dengan `aktor_id`; akses admin + guru via Gate `absensi.koreksi`.
- Verification: `php artisan test --filter=KoreksiAbsensiTest`.
- Dependencies: T11, T14
- Files: `app/Http/Controllers/Absensi/KoreksiController.php`, `app/Http/Requests/Absensi/KoreksiRequest.php`, `resources/views/absensi/admin/koreksi.blade.php`, `tests/Feature/Admin/KoreksiAbsensiTest.php`
- Scope: M (4 file, route sudah terdaftar di T14)

**T16 — Scheduler `absensi:auto-alpa`** · `M`
- Acceptance: T-06/T-07/T-08; command dijalankan via `schedule:run` tiap menit di `bootstrap/app.php`; hanya menandai yang belum H/T/I/S; `sumber=scheduler`; idempoten (dijalankan dua kali tidak duplikat).
- Verification: `php artisan test --filter=AutoAlpaTest` dengan `Carbon::setTestNow()`; `php artisan schedule:list`.
- Dependencies: T5, T11, T12
- Files: `app/Console/Commands/AutoAlpaCommand.php`, `app/Services/Absensi/AutoAlpaService.php`, `bootstrap/app.php`, `tests/Feature/Admin/AutoAlpaTest.php`
- Scope: M (4 file)

**Checkpoint D — setelah T14–T16**
- [ ] Scan ditolak → manual/piket → koreksi → audit; auto-alpa berjalan.
- [ ] Tidak ada endpoint/tabel "izin keluar" atau `jurusan` (test regresi).
- [ ] **Review dengan manusia sebelum lanjut.**

### Phase 4 — Portal Siswa, Rekap, Dashboard

**T17 — Portal siswa: absensi & riwayat koreksi** · `M`
- Acceptance: `GET siswa.absensi` menampilkan status hari ini, jadwal hari ini (hasil `JadwalResolver`, termasuk khusus), rekap harian/bulanan diri sendiri, riwayat koreksi; **tidak ada** form scan/manual/ubah data resmi; N+1 tercegah.
- Verification: `php artisan test --filter=PortalAbsensiTest`; login `siswa@tusmp.sch.id`.
- Dependencies: T12, T15
- Files: `app/Http/Controllers/Siswa/PortalAbsensiController.php`, `routes/web.php`, `resources/views/siswa/absensi/index.blade.php`, `resources/views/siswa/absensi/riwayat.blade.php`, `tests/Feature/Siswa/PortalAbsensiTest.php`
- Scope: M (5 file)

**T18 — Rekap harian/bulanan + filter + statistik** · `M`
- Acceptance: filter `tahun_ajaran_id`, `semester`, `tingkat_id`, `kelas_id`, rentang tanggal, `status`; ringkasan H/T/S/I/A per kelas & sekolah + persentase; eager load `student.kelas.tingkat`; hanya data yang diizinkan per role.
- Verification: `php artisan test --filter=RekapAbsensiTest` + assert jumlah query.
- Dependencies: T11, T12, T15
- Files: `app/Services/Absensi/RekapService.php`, `app/Http/Controllers/Absensi/RekapController.php`, `resources/views/absensi/admin/rekap.blade.php`, `routes/web.php`, `tests/Feature/Admin/RekapAbsensiTest.php`
- Scope: M (5 file)

**T19 — Ekspor Excel** · `S`
- Acceptance: memakai `StudentSpreadsheetHelper` (tanpa paket baru); kop `config('school')`, tanda tangan `SchoolProfile::current()`, baris ringkasan H/T/S/I/A; filter yang sama dengan rekap.
- Verification: `php artisan test --filter=ExportAbsensiExcelTest`; buka file hasil unduhan.
- Dependencies: T18
- Files: update `app/Support/StudentSpreadsheetHelper.php`, update `RekapController.php`, `tests/Feature/Admin/ExportAbsensiExcelTest.php`
- Scope: S (3 file)

**T20 — Dashboard admin & guru pakai angka nyata** · `M`
- Acceptance: kartu "Data Siswa" admin dari `User::count()` sudah ada; tambah kartu absensi hari ini (hadir/terlambat/alpa) & persentase; kartu dummy guru ("6 kelas", "98%") diganti data nyata dari absensi; role lain tidak berubah.
- Verification: `php artisan test --filter=DashboardAbsensiTest`; cek `/admin/dashboard` & `/guru/dashboard`.
- Dependencies: T18
- Files: `app/Http/Controllers/DashboardController.php` (baru, ekstraksi closure), `routes/web.php`, `resources/views/dashboard.blade.php`, `tests/Feature/Admin/DashboardAbsensiTest.php`
- Scope: M (4 file)

**T21 — Dashboard siswa pakai angka nyata** · `S`
- Acceptance: kartu "96% kehadiran" diganti persentase & status hari ini milik siswa; tidak menampilkan data siswa lain.
- Verification: `php artisan test --filter=DashboardSiswaAbsensiTest`.
- Dependencies: T20
- Files: `app/Http/Controllers/DashboardController.php`, `resources/views/dashboard.blade.php`, `tests/Feature/Siswa/DashboardSiswaAbsensiTest.php`
- Scope: S (3 file)

**Checkpoint E — MVP selesai**
- [ ] `php artisan test` seluruh suite hijau; `npm run build` sukses; `vendor/bin/pint --test` bersih.
- [ ] Semua success criteria §8 MVP terpenuhi (T, P, L, U, M, G, Q).
- [ ] Tidak ada kode untuk fitur yang dilarang (izin keluar/auto-kabur, jurusan, role).
- [ ] **Review akhir dengan manusia sebelum Fase 2.**

## Backlog Fase 2 (tidak masuk acceptance MVP)

- B1 — Koreksi massal (berdasarkan filter kelas/tingkat/tanggal/status) + pratinjau + audit per baris. **Selesai.**
- B2 — Rekap semester & tahun ajaran. **Selesai** (filter sudah ada sejak T18, diverifikasi dengan test di B2).
- B3 — Ekspor PDF dengan kop + tanda tangan (`barryvdh/laravel-dompdf`, Q3 disetujui). **Selesai.**
- B4 — Statistik per kelas & per sekolah (grafik). **Selesai** (bar komposisi status CSS, tanpa dependency baru).
- B5 — Notifikasi email orang tua (Q12: `students.email`; produksi butuh SMTP). **Selesai** (command harian 16:00, ambang & rentang di `config/absensi.php`, log anti-duplikat).
- B6 — Impor absensi + `absensi_import_logs`. **Selesai** (XLSX/CSV via helper existing, template, log agregat).
- B7 — Pengecualian role `siswa` dari 2FA saat 2FA ditambahkan (koordinasi dengan rekan tim). **Ditunda, belum ada 2FA.**

## Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Perubahan timezone memecah test existing yang pakai tanggal | High | T1 pertama; jalankan seluruh suite di Checkpoint A; perbaiki test existing bila perlu |
| SQLite unique dengan NULL ganda pada `(tanggal, student_id, mode)` | Medium | T11 menyisipkan test eksplisit duplikat-NULL; bila gagal, pakai partial index |
| Konflik jadwal khusus dua entri setingkat | Medium | R4 sudah diputuskan: deterministik + `JadwalBentrokException`, diuji di T5 |
| Format QR kartu lama belum diketahui (Q10) | Low | Config-driven; MVP hanya `S:<NISN>`; tidak memblokir |
| Tailwind v3/v4 campuran | Medium | Tidak mengubah konfigurasi build; pakai kelas existing; verifikasi `npm run build` tiap checkpoint |
| Gate guru vs `piketOverride` admin tertukar | High | T12 & T14 memisahkan jalur secara eksplisit + test per role |
| Menyentuh tabel `users` secara tidak sengaja | High | Dilarang di §17; test regresi memeriksa tidak ada migrasi baru ke `users` |

## Parallelization Opportunities

- **Bisa paralel setelah T1:** T2, T3, T9, T10.
- **Bisa paralel setelah T15:** T17 dan T18 (dua slice independen).
- **Wajib sequential:** T6→T7→T8 (berbagi `routes/web.php` & pola UI), T12→T13, T18→T19→T20→T21.
- **Butuh koordinasi:** kontrak `JadwalResolver` harus final (T5) sebelum T12/T16/T17/T18 memakainya.

## Open Questions

Tidak ada. Seluruh pertanyaan di `docs/rancangan-absensi-smp.md` §19 sudah tertutup pada 13 Des 2026.

---

**Langkah berikutnya:** review rencana ini. Setelah disetujui, implementasi dimulai dari **T1**, satu task per sesi, dengan TDD (test dulu) dan verifikasi tiap checkpoint. **Belum ada kode yang ditulis.**

---

## Perbaikan Prioritas (Disetujui 15 Des 2026)

Keputusan dependency: peta lokasi memakai **Leaflet via CDN + tile OpenStreetMap** (tanpa paket npm baru).

### UTAMA (memblokir penggunaan)

- **U1 — Pengaturan Lokasi Sekolah.** Halaman admin dengan peta Leaflet (klik/drag marker), input `sekolah_latitude`, `sekolah_longitude`, `radius_izin_scan`, tombol "Gunakan lokasi saya". Controller `PengaturanLokasiController` (admin only) + `PengaturanLokasiRequest`. Akar masalah: tanpa UI ini koordinat sekolah terkunci pada nilai seeder sehingga scan/manual selalu "di luar radius" bila lokasi asli berbeda.
- **U2 — Koordinat manual scan.** Satu pasang input bernama `latitude`/`longitude` yang dipakai baik oleh GPS maupun input manual (tanpa salin ke hidden). Mengetik koordinat otomatis menandai mode manual + mewajibkan alasan. Audit tetap mencatat diterima/ditolak.
- **U3 — Jadwal harian 7 baris tetap.** Controller memastikan tujuh baris (Senin–Minggu) ada untuk tahun ajaran terpilih; rute `store` dan `destroy` dihapus; UI hanya tombol Edit. Seeder tetap membuat tujuh baris.
- **U4 — Halaman bertab.** Kalender Libur, Jadwal Harian, dan Pengaturan Lokasi memakai satu komponen tab bersama di bawah `/admin/pengaturan`.

### UI SEKUNDER

- S1 Scan: pilih jenis/mode lewat kartu interaktif, bukan dropdown.
- S2 Manual: tanggal+waktu otomatis, tabel real-time, multi-select siswa, filter tingkat/rombel, kartu statistik.
- S3 Koreksi: filter status/tanggal/rombel.
- S4 Koreksi massal: multi-select baris + pratinjau data absensi.
- S5 Rekap: detail per siswa + pagination + ekspor per bulan.
- S6 Template PDF formal mengikuti `docs/referensi-rekap-absensi-pdf.txt`.

Eksekusi: Update spec/plan/todo → U1–U4 (TDD per slice) → S1–S6 → verifikasi penuh (test, build, pint, audit).

---

## Revisi (16 Des 2026)

### Sistem

- **R1 — Halaman pratinjau ekspor.** Rute `admin.rekap.preview`. Pengganti tombol download langsung: user melihat laporan dulu, lalu memilih Cetak / Download PDF / Download Excel. Filter: `periode` (bulan/semester/tahun), `bulan`, `semester`, `tahun_ajaran_id`, `kelas_id` (semua atau satu rombel).
- **R2 — Ekspor sesuai periode.** Bulan → lembar harian per rombel. Semester/tahun → ringkasan per rombel. Satu view Blade dipakai pratinjau & PDF (toolbar hanya saat pratinjau).
- **R3 — Pagination 15 baris** untuk Rekap per Siswa dan Ringkasan per Rombel (param terpisah `siswa_page` & `kelas_page`).
- **R4 — Hapus Detail Absensi** dari halaman rekap.
- **R5 — Statistik baru dengan chart & animasi halus** (donut + tren harian), tanpa dependency baru.
- **R6 — Koreksi Massal: filter cepat** "Hari ini" dan "7 hari terakhir" yang mengisi tanggal mulai/selesai otomatis (Asia/Jakarta).

### UI

- **R7 — Sidebar ringkas dengan sub-menu.** Grup "Absensi" (Scan, Manual, Koreksi, Koreksi Massal), grup "Rekapitulasi" (Rekap, Impor), dan satu menu "Pengaturan Absensi & Jadwal" menggantikan Jadwal Harian + Kalender Libur + Pengaturan Lokasi.

Eksekusi: R1–R2 → R3–R5 → R6 → R7 → verifikasi penuh.
