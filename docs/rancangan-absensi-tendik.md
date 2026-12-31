# Rancangan: Sistem Absensi Tendik via QR Ruangan (DRAFT, belum ada kode)

> Status: **T1–T4 selesai** · 31 Des 2026  
> Prasyarat: modul master Tendik dari rekan tim (`tendiks`, `TendikController`, `routes/tendik.php`, `role:tendik`) sudah ada.

## 1. Kebutuhan yang Disampaikan

- **1 scan / 1 entri per hari per tendik**, **tanpa aturan waktu** (tidak ada toleransi, tidak ada mode masuk/pulang, tidak ada jadwal).
- Tendik memindai **QR ruangan** (mis. Ruang TU, Administrasi) → tercatat **Hadir** di ruangan ituapada jam scan.
- Validasi: **radius sekolah** (sama seperti siswa & guru; koordinat manual tetap lewat gate + `absensi_koordinat_manual_logs`).
- Modul **Ruangan** baru (mirip modul Kelas): tiap ruangan punya `qr_token` & QR cetak.
- **Absen mandiri tanpa scan** untuk tendik (`sakit`/`izin`), teraudit.
- UI:
  - Halaman **Rekap Absensi Tendik**: tabel menampilkan **tempat scan (ruangan)**, **jam scan**, **% Hadir dengan bar progress**, status H/S/I.
  - Halaman **Detail Absensi satu Tendik**: filter **per minggu / bulan / semester / tahun** (+ total), **Export Excel** & **Cetak PDF**.

## 2. Pemetaan ke Arsitektur Existing

| Kebutuhan | Implementasi usulan | Meniru |
|---|---|---|
| QR Ruangan | tabel `ruangans` (`nama_ruangan`, `kode_ruangan`, `qr_token`, `keterangan`, `status_aktif`), payload **`R:<token acak>`**, CRUD admin + cetak & reset QR + PDF A5 bersih | `kelas.qr_token`, `QrKelasService`, `admin.kelas.qr` |
| Penyimpanan absensi | tabel **`absensi_tendiks`**: `tanggal`, `user_id`, `tendik_id`, `ruangan_id` (nullable utk mandiri), `waktu` (nullable utk mandiri), `status` (`hadir\|sakit\|izin`), `sumber` (`scan\|mandiri\|manual\|koreksi`), koordinat, `koordinat_manual`, `alasan`, `created_by`, `updated_by`; **unique(`tanggal`,`user_id`)** memaksa 1 entri/hari | `absensi_guru_slots`, `absensi` |
| Audit | tabel **`absensi_tendik_logs`** (field_diubah, nilai_lama/baru, alasan, aktor_id) untuk koreksi & input manual | `absensi_guru_slot_logs` |
| Validasi scan | `AbsensiTendikService::scan()`: parse `R:<token>` → cek `Ruangan` aktif → cek radius & koordinat (`GeoLocationService`, `PengaturanAbsensi`) → cek belum ada entri hari ini → simpan `hadir` + ruangan + waktu | `AbsensiGuruSlotService` |
| Portal mandiri | `role:tendik`: `GET /tendik/absensi` + `POST /tendik/absensi/mandiri`, target = akun login, `sakit\|izin`, wajib alasan, 1 entri/hari, teraudit, tanpa approval | `AbsensiMandiriGuruController` |
| Scan UI | `ScanController` cabang `jenis=tendik`, `scan-kamera.js` `R:` → `tendik`, panel kanan menampilkan daftar ruangan & status scan hari ini, pop-up menampilkan nama ruangan + jam | `scan.blade.php` |
| Manual piket (opsional, lihat Q3) | cabang `jenis=tendik` di `ManualAbsensiController` (1 entri/hari, pilih ruangan opsional, status hadir/sakit/izin + alasan, teraudit) | `ManualAbsensiController` |
| Rekap & detail | `RekapService::laporanTendik()` + `detailTendik()`, view `rekap_tendik.blade.php` (bar `% Hadir`, kolom Ruangan & Jam), `rekap_tendik_detail.blade.php` + PDF/Excel, route `admin.rekap.tendik.*` | `rekap_guru.blade.php`, `rekap_guru_detail.blade.php` |

**Invariant yang dijaga:** `users` tidak disentuh, gate RBAC existing (`absensi_rekap,view`, dll.), `Asia/Jakarta` + `id`, GPS + audit koordinat manual, 1 entri/hari per tendik, tidak ada `terlambat`/`alpa`, tidak ada mode masuk/pulang untuk tendik, QR siswa `S:<NISN>` & QR kelas `K:<token>` tidak berubah.

## 3. Keputusan (disepakati 31 Des 2026)

1. **Q1 — Modul Ruangan lengkap sekarang:** CRUD admin, QR, cetak & reset QR, PDF A5 bersih, dan seeder demo ruangan.
2. **Q2 — Scan saat libur tetap boleh:** tidak ada aturan waktu/jadwal/libur untuk tendik; **koordinat & radius sekolah tetap wajib**.
3. **Q3 — Portal mandiri + manual piket keduanya tersedia:** portal `role:tendik` untuk diri sendiri, dan cabang `jenis=tendik` di Absensi Manual untuk fallback piket; keduanya 1 entri/hari & teraudit.
4. **Q4 — QR Ruangan `R:<token acak>`:** token bisa di-reset, `kode_ruangan` tetap ditampilkan di kartu cetak.

## 4. Urutan Implementasi Usulan (setelah konfirmasi)

- [x] **T1 · Modul Ruangan + QR**: migrasi `ruangans`, model, `QrCodeParser::parseRuangan`, `RuanganQrService`, CRUD admin, cetak QR & PDF A5, `RuanganDemoSeeder` (6 ruangan). · `php artisan test --filter=RuanganQrTest` hijau.
- [x] **T2 · Tabel absensi tendik + service scan**: migrasi `absensi_tendiks` & `absensi_tendik_logs`, model, `AbsensiTendikService`, integrasi `ScanController`/`ScanRequest`/`scan-kamera.js` & UI scan + RBAC default tendik. · `php artisan test --filter=ScanTendikTest` hijau.
- [x] **T3 · Portal mandiri & manual piket tendik**: route `role:tendik`, request, controller, view + menu sidebar; cabang `jenis=tendik` di absensi manual. · `php artisan test --filter=AbsensiTendikMandiriDanManualTest` hijau.
- [x] **T4 · Rekap & detail tendik**: `RekapService`, controller, view rekap (bar + ruangan + jam), view detail + filter 5 rentang + PDF/Excel, route & menu. · `php artisan test --filter=RekapTendikTest` hijau.

### Checkpoint T

- [x] `php artisan test` hijau (434 test, 3350 assertions), `npm run build` hijau, pint hijau.
