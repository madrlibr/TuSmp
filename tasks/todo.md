# Task List — Sistem Absensi & Portal Siswa SMP (MVP)

> Rencana lengkap: `tasks/plan.md` · Spec: `docs/rancangan-absensi-smp.md` v0.2 (disetujui 13 Des 2026)
> Belum ada kode yang ditulis. Implementasi dimulai setelah rencana ini disetujui.

## Phase 1 — Fondasi & Master

- [x] **T1** Konfigurasi waktu (`Asia/Jakarta`, locale `id`), `config/absensi.php`, Gate `absensi.koreksi` & `absensi.manual_koordinat`
- [x] **T2** Skema & model `tahun_ajaran` + `jadwal_harian`
- [x] **T3** Skema & model `kalender_libur` + `jadwal_khusus`
- [x] **T4** `pengaturan_absensi` + seeder master
- [x] **T5** `JadwalResolver` + aturan konflik R4 + validasi pasca-resolusi

## Checkpoint A — setelah T1–T5

- [x] Seluruh test hijau (79 test); `migrate:fresh --seed` sukses pada DB sementara; nama kolom == kamus field §5
- [ ] **Review manusia**

- [x] **T6** CRUD `tahun_ajaran` (UI admin)
- [x] **T7** CRUD `jadwal_harian` (UI admin, validasi T-07)
- [x] **T8** CRUD `kalender_libur` + `jadwal_khusus` (UI admin, tanpa jurusan)
- [x] **T9** `QrCodeParser` + `GeoLocationService`
- [x] **T10** `AbsensiToleransiService` (T-01…T-08, 100% cabang)

## Checkpoint B — setelah T6–T10

- [x] Resolver + toleransi hijau (117 test); alur master bisa dipakai dan terverifikasi di browser
- [ ] **Review manusia**

## Phase 2 — Scan

- [x] **T11** Skema & model `absensi` + `absensi_koreksi_logs`
- [x] **T12** Endpoint scan siswa & guru (POST+CSRF, QR, GPS, T-01…T-05, P-01…P-04, L-01…L-06)
- [x] **T12c** Kamera scanner QR (BarcodeDetector + ZXing, mirror preview, ganti kamera, auto-submit)
- [x] **T13** Koordinat manual + `absensi_koordinat_manual_logs` (G-03…G-05)

## Checkpoint C — setelah T11–T13 dan T12c

- [x] Scan end-to-end di browser; pesan T-03 persis; override admin & GPS terverifikasi; kamera & koordinat manual terverifikasi
- [ ] **Review manusia**

## Phase 3 — Manual, Koreksi, Auto-alpa

- [x] **T14** Absensi manual siswa & guru (M-01…M-06, alasan wajib, siswa 403)
- [x] **T15** Koreksi tunggal + audit (Q-06/Q-07)
- [x] **T16** Scheduler `absensi:auto-alpa` + schedule tiap menit (T-06…T-08)

## Checkpoint D — setelah T14–T16

- [x] Scan ditolak → manual → koreksi → audit; auto-alpa idempoten (162 test hijau)
- [x] Test regresi: tidak ada izin keluar/auto-kabur/jurusan/migrasi ke `users`
- [ ] **Review manusia**

## Phase 4 — Portal, Rekap, Dashboard

- [x] **T17** Portal siswa: absensi hari ini, jadwal (termasuk khusus), rekap, riwayat koreksi
- [x] **T18** Rekap harian/bulanan + filter + statistik H/T/S/I/A
- [x] **T19** Ekspor Excel (pakai `StudentSpreadsheetHelper`, kop + tanda tangan)
- [x] **T20** Dashboard admin & guru pakai angka nyata
- [x] **T21** Dashboard siswa pakai angka nyata

## Checkpoint E — MVP selesai

- [x] `php artisan test` hijau (174 test), `npm run build` hijau (T12c), pint pada semua file yang disentuh hijau. Catatan: `pint --test` seluruh repo masih gagal pada file lama yang tidak disentuh.
- [x] Semua success criteria §8 MVP terpenuhi
- [x] **Review akhir sebelum Fase 2** (disetujui)

## Backlog Fase 2

- [x] B1 Koreksi massal (179 test hijau)
- [x] B2 Rekap semester/tahun ajaran (sudah ada di T18, dikunci dengan test)
- [x] B3 Ekspor PDF (kop + tanda tangan)
- [x] B4 Statistik grafik per rombel & sekolah
- [x] B5 Notifikasi email orang tua (187 test hijau)
- [x] B6 Impor absensi + `absensi_import_logs` (191 test hijau)
- [ ] B7 Kecualikan siswa dari 2FA — **ditunda**: belum ada 2FA di proyek (koordinasi rekan tim)

## Perbaikan Prioritas — UTAMA

- [x] **U1** Pengaturan Lokasi Sekolah: controller + request + halaman peta Leaflet CDN + rute + menu (admin only)
- [x] **U2** Scan: input koordinat tunggal dipakai GPS & manual, auto-detect mode manual, alasan wajib
- [x] **U3** Jadwal harian: 7 baris tetap, hapus rute tambah/hapus, UI edit-only, seeder 7 baris
- [x] **U4** Satukan Kalender Libur + Jadwal Harian + Pengaturan Lokasi dalam tab bersama

## Perbaikan Prioritas — UI SEKUNDER

- [x] **S1** Scan: kartu pilihan jenis & mode
- [x] **S2** Manual: waktu otomatis, tabel real-time, multi-select, filter rombel/tingkat, statistik
- [x] **S3** Koreksi: filter tambahan
- [x] **S4** Koreksi massal: multi-select + pratinjau data absensi
- [x] **S5** Rekap: per siswa + pagination + ekspor per bulan
- [x] **S6** Template PDF formal sesuai referensi
- [x] **S7** Kalender libur: tampilan kalender bulanan interaktif

### Checkpoint F — setelah UTAMA

- [x] `php artisan test` hijau, `npm run build` hijau, pint pada file yang disentuh hijau

## Revisi (16 Des 2026)

- [x] **R1** Halaman pratinjau ekspor dengan filter periode (bulan/semester/tahun) + rombel
- [x] **R2** Ekspor PDF/Excel mengikuti periode; tombol Cetak dari pratinjau
- [x] **R3** Pagination 15 baris terpisah untuk per siswa (`siswa_page`) & per rombel (`kelas_page`)
- [x] **R4** Bagian Detail Absensi dihapus dari halaman rekap
- [x] **R5** Statistik baru: donut + tren 14 hari dengan animasi halus
- [x] **R6** Filter cepat "Hari ini" & "7 hari terakhir" di Koreksi Massal
- [x] **R7** Sidebar: grup Absensi, Rekapitulasi, dan satu menu Pengaturan Absensi & Jadwal

### Checkpoint G — revisi

- [x] `php artisan test` hijau (216 test), `npm run build` hijau, pint hijau, verifikasi browser tanpa console error

## Penambahan lanjutan

- [x] **R8** Rekap Absensi Guru: pratinjau + filter periode + Cetak/Download PDF/Download Excel
- [x] **R9** Impor absensi guru (kolom `user_id`, template guru terpisah) dan mode absen di Koreksi Massal

### Checkpoint H

- [x] `php artisan test` hijau (221 test), `npm run build` hijau, pint hijau

## Perbaikan 17 Des 2026

- [x] **R10** Manual: pilih guru pakai tabel + multi-select (`user_ids[]`) & pencarian
- [x] **R11** Cetak pratinjau rekap siswa/guru: judul halaman tidak ikut tercetak
- [x] **R12** Koreksi Massal: pencarian pada pratinjau data
- [x] **R13** Halaman Rekap Guru untuk melihat data tanpa cetak
- [x] **R14** Rekap guru semester/tahun memakai ringkasan total (bukan kolom harian)

### Checkpoint I

- [x] `php artisan test` hijau (223 test), `npm run build` hijau, pint hijau

## Cetak Kartu Siswa (21 Des 2026)

- [x] **K1** Paket `bacon/bacon-qr-code` dipasang (QR lokal `S:<NISN>`, tanpa API eksternal)
- [x] **K2** `KartuSiswaService`: payload/SVG QR + data kartu (foto, nama, NISN, kelas, TTL, alamat, username, password awal)
- [x] **K3** Halaman seleksi siswa: filter tingkat/rombel/pencarian + multi-select + pratinjau + PDF depan/belakang
- [x] **K4** Depan portrait 50×80 mm (foto, nama, NISN, QR); belakang landscape 80×50 mm (nama, TTL, NISN, alamat, username & password)

### Checkpoint J

- [x] `php artisan test` hijau (231 test), `npm run build` hijau, pint hijau, pratinjau terverifikasi di browser

## Penyesuaian ke referensi (21 Des 2026)

- [x] **K5** Sistem cetak disamakan dengan referensi: halaman seleksi rombel/individual, panel pengaturan (sisi, layout grid2x5/grid3x4/pair, password, file), pratinjau A4 per lembar, Cetak/Download via html2pdf.js, dan `cetak()` DomPDF depan+belakang (zip untuk `both`)
- [x] **K6** Desain kartu memakai template referensi (tanpa jurusan/kejuruan sesuai aturan proyek); QR lokal dipakai di pratinjau dan PDF
- [x] **K7** Hapus view kartu buatan sebelumnya yang sudah tidak dipakai

### Checkpoint K

- [x] `php artisan test` hijau (233 test), `npm run build` hijau, pint hijau

## Perombakan UI Portal Siswa (21 Des 2026)

- [x] **U1** Sidebar siswa: hapus grup duplikat, satu grup "Portal Siswa" (Dashboard, Absensi Saya, Riwayat Absensi, Data Siswa, Berkas Siswa)
- [x] **U2** Header sidebar diganti profil siswa (foto/inisial, nama, NISN) menyerupai referensi
- [x] **U3** Scrim sidebar dengan blur kuat + animasi masuk/keluar; sidebar slide halus
- [x] **U4** Topbar sticky + tombol dashboard & profil siswa
- [x] **U5** Animasi loading awal, fade-in konten, dan transisi komponen

### Checkpoint L

- [x] `php artisan test` hijau (235 test), `npm run build` hijau, verifikasi browser sidebar & topbar siswa

## Penyesuaian 22 Des 2026

- [x] **M1** Overlay modal dinaikkan di atas sidebar (`z-[100]`) di seluruh halaman yang memakai modal
- [x] **M2** Halaman baru `siswa.data.show`: Data Diri Siswa mode view (profil, kelengkapan data, Cetak Biodata, Edit Biodata, tab data)
- [x] **M3** Form data siswa dipecah: tab A. Data Pribadi, B. Tempat Tinggal, C. Kesehatan, D. Bantuan & Rekening
- [x] **M4** Command palette pencarian menu dengan shortcut Ctrl+K / ⌘K, navigasi ↑↓ + Enter, Escape

### Checkpoint M

- [x] `php artisan test` hijau (239 test), `npm run build` hijau, pint hijau, verifikasi browser command palette & halaman data siswa

## Perombakan 23 Des 2026

- [x] **N1** Template cetak Biodata Siswa (`siswa.data.biodata`) mengikuti referensi
- [x] **N2** Kalender libur: multi-select rombel (`target_kelas_ids` JSON) + resolver & tampilan daftar
- [x] **N3** Jadwal harian: tabel inline 7 baris + simpan sekaligus + kolom catatan
- [x] **N4** Template Rekap Guru semester/tahun mengikuti gaya ringkasan siswa
- [x] **N5** UI Scan Absensi mengikuti referensi (tombol masuk/pulang, kamera gelap, jam & daftar scan terakhir)

### Checkpoint N

- [x] `php artisan test` hijau (242 test), `npm run build` hijau, pint hijau, verifikasi browser halaman scan

## Kalender Libur & API (23 Des 2026)

- [x] **O1** Hapus modal kalender libur: form "Tambah Hari Libur" inline di samping kalender (klik tanggal/Edit mengisi form yang sama)
- [x] **O2** `HariLiburApiService` + `config/hari_libur.php`: tarik libur nasional dari api-harilibur.netlify.app (normalisasi tanggal, dedup, hanya nasional)
- [x] **O3** Halaman pratinjau tarik API (pilih tahun, centang tanggal baru, tipe Penuh/Acara, status Baru/Sudah Ada) + simpan idempoten

### Checkpoint O

- [x] `php artisan test` hijau (244 test), `npm run build` hijau, pint hijau, verifikasi browser kalender & API (16 libur nasional terambil)

## Perbaikan 23 Des 2026 (lanjutan)

- [x] **P1** Daftar hari libur: checkbox per baris, Pilih Semua / Kosongkan / Hapus Terpilih (hapus massal)
- [x] **P2** Jadwal harian: jam boleh kosong pada hari libur + pesan validasi Bahasa Indonesia (perbaiki `validation.required`)
- [x] **P3** Overlay modal menutupi seluruh layer: hapus `transform` sisa animasi `.tu-masuk` yang membatasi `fixed` pada konten
- [x] **P4** Halaman kartu siswa di Kelola Data Siswa (`admin.students.kartu`) + tombol "Kartu" di tabel

### Checkpoint P

- [x] `php artisan test` hijau (248 test), `npm run build` hijau, pint hijau, verifikasi browser overlay modal & halaman baru

## Perbaikan Absensi 24 Des 2026

- [x] **Q1** Scan pulang ditolak bila siswa belum absen masuk hari ini
- [x] **Q2** UI Scan: countdown menuju jam pulang, sisa toleransi, dan durasi scan pulang
- [x] **Q3** Pop-up kartu siswa (foto, nama, NISN, status) 2,5 detik setelah scan berhasil
- [x] **Q4** Warna badge status: Hadir hijau, Terlambat oranye, Sakit kuning, Izin biru, Alpa merah (komponen `x-status-badge`)

### Checkpoint Q

- [x] `php artisan test` hijau (264 test), `npm run build` hijau, pint hijau

## Modul Guru (26 Des 2026)

- [x] **G1** Porting modul master guru dari referensi: migrasi (`agama`, `gurus`, dossier/DUK, `riwayat_wali_kelas`, `lokasi_arsips`, `berkas_gurus`), model, controller, service impor real-time, seeder, view, dan 24 test referensi yang disesuaikan
- [x] **G2** Adaptasi ke proyek: `ProfilSekolah` adapter, `layouts/admin.blade.php` wrapper, helper spreadsheet existing (tanpa PhpSpreadsheet), `role:admin`, menu Kepegawaian di sidebar

### Checkpoint R

- [x] `php artisan test` hijau (288 test, 1960 assertions), `npm run build` hijau, pint hijau, verifikasi browser halaman guru/berkas/lokasi/duk

## Absensi Guru per Jam Pelajaran via QR Kelas (29 Des 2026)

> Rancangan: `docs/rancangan-absensi-guru-qr-kelas.md`

- [x] **GQ1** QR kelas `K:<token acak>`: kolom `kelas.qr_token` + backfill, `QrCodeParser::parseKelas`, cetak & reset QR di admin kelas
- [x] **GQ2** `JadwalPelajaranSlotResolver`: verifikasi jadwal guru, kelas, jam & penolakan bentrok
- [x] **GQ3** `absensi_guru_slots` + `AbsensiGuruSlotService`: 2 scan per slot (masuk & selesai, waktu bebas), tetap cek jadwal/kelas/koordinat/radius & audit koordinat manual; QR guru `G:<user_id>` dihapus dari scan
- [x] **GQ4** Guard "guru tidak boleh `alpa`/`terlambat`" di `Absensi::booted::saving` + request manual/koreksi & impor
- [x] **GQ5** Portal absen mandiri guru (`sakit`/`izin` per tanggal atau per slot, tanpa approval, teraudit) + menu sidebar
- [x] **GQ6** Tutup slot admin ber-audit (`absensi_guru_slot_logs`) + `RekapService::laporanGuru()` menggabungkan `absensi` & `absensi_guru_slots` pada tampilan/PDF/Excel

### Checkpoint S

- [x] `php artisan test` hijau (374 test, 2874 assertions), `npm run build` hijau, pint hijau, verifikasi browser halaman QR kelas, scan, rekap guru & portal mandiri guru

## Rekap Guru — Bar Persentase & Detail Tunggal (30 Des 2026)

- [x] **RG1** Bar progress `% Hadir` pada tabel Rekap Guru + tautan "Lihat Detail" per guru
- [x] **RG2** Halaman detail absensi satu guru (`admin.rekap.guru.detail`): data tunggal harian & slot mengajar, filter per minggu/bulan/semester/tahun/total, paginasi 15
- [x] **RG3** Ekspor PDF (kop sekolah + logo + tanda tangan) dan Excel untuk detail guru sesuai filter aktif

### Checkpoint T

- [x] `php artisan test` hijau (379 test, 2904 assertions), `npm run build` hijau, pint hijau, verifikasi browser bar persentase & halaman detail

## Absensi Tendik via QR Ruangan (31 Des 2026)

> Rancangan: `docs/rancangan-absensi-tendik.md`

- [x] **T1** Modul Ruangan (`ruangans`, QR `R:<token acak>`, CRUD admin, cetak QR & PDF A5, `RuanganDemoSeeder` 6 ruangan)
- [x] **T2** `absensi_tendiks` & `absensi_tendik_logs`, scan 1x/hari via QR ruangan + radius sekolah (tanpa aturan waktu/libur), UI scan & kamera `R:` → tendik
- [x] **T3** Portal absen mandiri tendik (`sakit`/`izin`, tanpa scan) + jalur manual piket `jenis=tendik` dengan ruangan opsional
- [x] **T4** Rekap tendik (tempat & jam scan terakhir, bar `% Hadir`) + halaman detail satu tendik (filter minggu/bulan/semester/tahun/total, PDF & Excel)

### Checkpoint U

- [x] `php artisan test` hijau (434 test, 3350 assertions), `npm run build` hijau, pint hijau
