# Diskusi: Penyesuaian Absensi Manual Guru & Halaman Scan (DRAFT, belum ada kode)

> Status: **MG1–MG3 selesai; MG4 menunggu aba-aba** · 30 Des 2026  
> Latar: setelah GQ1–GQ6, guru absen **per jam pelajaran** via **QR kelas** (2 scan per slot: masuk & selesai, mode masuk/pulang hanya siswa, tanpa `terlambat`/`alpa`, koordinat + jadwal + kelas tetap divalidasi).

## 1. Ketidaksesuaian yang Ditemukan

### A. Halaman Absensi Manual (`resources/views/absensi/admin/manual.blade.php`, `ManualAbsensiController`, `ManualAbsensiRequest`)
| No | Masalah | Dampak |
|---|---|---|
| A1 | Opsi status **`Alpa (A)` masih tampil**; JS hanya menonaktifkan `#status-terlambat` saat `jenis=guru` | User bisa memilih `alpa`, lalu ditolak backend dengan pesan validasi (membingungkan). Hint masih tertulis "Guru tidak mengenal status terlambat" padahal `alpa` juga dilarang |
| A2 | Field **Mode `Masuk`/`Pulang` tetap tampil** saat `jenis=guru` | Tidak sesuai sistem baru (guru tidak punya mode masuk/pulang) |
| A3 | **Statistik Hari Ini & Tabel Real-time hanya membaca `absensi`** | Scan QR kelas guru yang tersimpan di `absensi_guru_slots` **tidak muncul** saat piket memantau manual real-time |
| A4 | Manual `jenis=guru` status `hadir` **menulis baris `absensi` harian**, bukan `absensi_guru_slots` | "Slot Hadir Lengkap", detail per jam, dan rekap slot tidak mencerminkan input manual; muncul dua sumber kebenaran yang tidak sinkron |
| A5 | Pilihan guru menampilkan semua `role:admin,guru` tanpa info jadwal/jam pelajaran | Sulit saat ingin mencatat hadir/izin untuk **satu jam tertentu** |

### B. Halaman Scan Absensi (`resources/views/absensi/guru/scan.blade.php`, `ScanController::index`, `resources/js/scan-kamera.js`)
| No | Masalah | Dampak |
|---|---|---|
| B1 | Panel kanan masih menampilkan **countdown "Menuju Jam Pulang", "Toleransi Habis", "Sisa Durasi Scan Pulang"** (khusus siswa) | Tidak relevan & menyesatkan untuk guru (waktu scan dibebaskan, tidak ada pulang/toleransi) |
| B2 | Daftar **"Scan Siswa Terakhir Hari Ini"** hanya berisi `Absensi` siswa | Aktivitas scan QR kelas guru tidak terpantau di halaman scan |
| B3 | Pop-up hasil scan guru menampilkan `nisn = "Guru"`, `mode = "masuk"/"selesai"` | Kurang informatif; sebaiknya nama kelas + mapel + jam + fase "Scan Masuk"/"Scan Selesai" |
| B4 | Tidak ada **penanda slot aktif** (sedang menunggu scan masuk atau scan selesai) | Guru tidak tahu apakah scan berikutnya akan dicatat sebagai masuk atau selesai; rawan bingung bila punya beberapa jadwal sehari |
| B5 | Petunjuk/placeholder masih menyebut format kartu untuk siswa (untuk guru sudah diubah ke `K:<token>`) | Perlu dicek ulang agar konsisten dengan alur 2 scan per slot & validasi koordinat |

### C. Konsistensi pendukung (sudah/akan terdampak)
- `AbsensiMandiriGuruService` (portal mandiri) sudah memakai `absensi_guru_slots` untuk cakupan per slot dan `absensi` untuk sehari penuh.
- Audit: `absensi_guru_slot_logs` untuk perubahan slot; `absensi_koreksi_logs` untuk `absensi`. Input manual berbasis slot **wajib** menulis log di `absensi_guru_slot_logs`.
- `RekapService::detailGuru()` & `laporanGuru()` sudah menggabungkan kedua sumber; bila manual guru tetap menulis `absensi` harian, metrik "Slot Hadir Lengkap" tidak akan bertambah (lihat Q1).

## 2. Usulan Arah Penyesuaian

### A. Absensi Manual Guru
1. **Saat `jenis=guru`:** sembunyikan Mode & opsi `terlambat`/`alpa`; status hanya `hadir`, `sakit`, `izin`; hint diperbarui: *"Guru hanya mengenal Hadir, Sakit, dan Izin; absensi Guru dicatat per jam pelajaran."*
2. **Sumber penulisan (bergantung Q1):**
   - *Usulan (Q1=A):* untuk `jenis=guru`, tampilkan pilihan **Cakupan: Per Jam Pelajaran (slot) / Sehari Penuh (luar jadwal)** + daftar jam pelajaran hari itu (jam, kelas, mapel, status saat ini).
     - **Per slot + `hadir`** → tulis `absensi_guru_slot` (`waktu_masuk` & `waktu_selesai` terisi, `sumber=manual`, `alasan` wajib) + `absensi_guru_slot_logs` (`field_diubah='created'`).
     - **Per slot + `sakit`/`izin`** → tulis `absensi_guru_slot` status terkait (selaras portal mandiri).
     - **Sehari penuh** → tetap tulis `absensi` (fallback acara/rapat dadakan tanpa jadwal) + `absensi_koreksi_logs`.
   - *Alternatif (Q1=B):* tetap tulis `absensi` harian; perbaiki UI & real-time saja, tanpa sinkronisasi slot.
3. **Statistik & Tabel Real-time:** gabungkan `absensi` + `absensi_guru_slots` (tanggal aktif), tampilkan kolom "Jenis" (`Harian`/`Slot`) dan "Jam/Kelas" agar scan QR kelas guru langsung terlihat.

### B. Halaman Scan Guru
1. Saat `jenis=guru`, panel kanan **countdown siswa diganti** menjadi **"Jadwal & Status Slot Hari Ini"**: tiap baris menampilkan jam, kelas, mapel, dan status (`Belum scan`, `Menunggu scan selesai`, `Selesai`, `Sakit`/`Izin`), dengan penanda slot yang sedang aktif. Saat `jenis=siswa`, countdown tetap seperti sekarang.
2. Daftar "Scan Terakhir" menampilkan **slot guru terakhir** saat `jenis=guru`, dan **scan siswa terakhir** saat `jenis=siswa`.
3. Pop-up hasil scan guru: nama guru, `Kelas · Mapel · Jam ke-X`, fase `Scan Masuk`/`Scan Selesai`, badge `Hadir`.
4. Pastikan kamera auto-submit tidak mengirim dua kali untuk satu QR yang sama, dan setelah scan pertama halaman langsung siap menerima scan kedua.

## 3. Keputusan (disepakati 30 Des 2026)

1. **Q1 — Manual guru berbasis slot + fallback harian:** untuk `jenis=guru`, penulisan utama ke `absensi_guru_slots` (+ `absensi_guru_slot_logs`); opsi **Sehari Penuh (luar jadwal)** tetap menulis `absensi` (+ `absensi_koreksi_logs`) untuk acara/rapat dadakan.
2. **Q2 — `hadir` manual slot langsung lengkap:** `waktu_masuk` dan `waktu_selesai` diisi sekaligus (dari `jam_mulai`/`jam_selesai` jadwal, atau waktu yang diinput), `sumber=manual`, `alasan` wajib, dicatat di `absensi_guru_slot_logs` (`field_diubah='created'`).
3. **Q3 — Panel kanan scan guru:** countdown khusus siswa **diganti** dengan **Jadwal & Status Slot Hari Ini** saat `jenis=guru`; saat `jenis=siswa` tetap menampilkan countdown seperti sekarang.
4. **Q4 — Cakupan `sakit`/`izin` manual guru:** **harian atau per slot**, selaras dengan portal absen mandiri guru.

## 4. Urutan Implementasi (vertikal, setelah aba-aba)

> Tidak ada kode yang ditulis pada tahap diskusi ini.

- [x] **MG1 · UI & validasi manual guru** (S): saat `jenis=guru`, sembunyikan Mode serta opsi `terlambat`/`alpa`; tampilkan cakupan `Per Jam Pelajaran` / `Sehari Penuh`, pilih jam pelajaran hari ini (jam, kelas, mapel, status), perbarui hint & `ManualAbsensiRequest`. · `php artisan test --filter=ManualAbsensiGuruUiTest|AbsensiManualTest` hijau.
- [x] **MG2 · Penulisan manual guru berbasis slot + audit** (M): `AbsensiManualGuruSlotService` menulis `absensi_guru_slots` (hadir langsung lengkap dari jam jadwal, atau sakit/izin per slot) + `absensi_guru_slot_logs`; fallback harian tetap ke `absensi` + `absensi_koreksi_logs`; cegah duplikasi & jadwal tak ditemukan ditolak. · `php artisan test --filter=ManualAbsensiGuruSlotTest` hijau.
- [x] **MG3 · Statistik & tabel real-time gabungan** (S): `ManualAbsensiController::index`/`data` menggabungkan `absensi` + `absensi_guru_slots`, tampilkan kolom `Jenis` (`Harian`/`Slot`) dan `Mode / Jam`; slot belum lengkap tidak dihitung Hadir. · `php artisan test --filter=ManualRealtimeGabunganTest` hijau.
- **MG4 · Halaman scan guru** (M): panel kanan berganti ke Jadwal & Status Slot saat `jenis=guru`; daftar "Scan Terakhir" mengikuti jenis; pop-up hasil scan menampilkan kelas, mapel, jam, dan fase; cek kamera auto-submit tidak double-submit. · `php artisan test --filter=ScanGuruQrKelasTest|ScanAbsensiTest` + verifikasi browser.
- **Checkpoint:** `php artisan test` seluruh suite, `npm run build`, `vendor/bin/pint`, uji browser manual & scan untuk `jenis=siswa` dan `jenis=guru`.
