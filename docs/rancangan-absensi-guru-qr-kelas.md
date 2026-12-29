# Rancangan: Absensi Guru per Jam Pelajaran via QR Kelas (DRAFT, belum diimplementasi)

> Status: **rancangan final untuk review sebelum implementasi** · 28 Des 2026  
> Terkait: `docs/rancangan-absensi-smp.md` v0.2, modul `jadwal_pelajaran` (rekan tim), modul guru (`gurus`, `mata_pelajaran`).

## 1. Alur Final yang Disepakati

Setiap kelas memasang **kode QR kelas** (`K:<token acak>`).

**Aturan inti:**
- **Mode `masuk`/`pulang` hanya untuk siswa.** Guru **tidak** memiliki absen masuk/pulang harian.
- Guru **hanya absen pada jam pelajaran yang dijadwalkan**, dengan **dua kali scan QR kelas per slot**:
  1. **Scan pertama** → mencatat `waktu_masuk` (mulai mengajar).
  2. **Scan kedua** → mencatat `waktu_selesai` (selesai mengajar).
- Bila guru punya jadwal lain di kelas/jam berikutnya, **siklus 2 scan diulang untuk slot itu**.
- **Waktu scan dibebaskan** (tidak ada jendela ketat, **tidak ada status `terlambat`**, tidak ada status `ditolak` di rekap): scan lebih awal/lambat dari `jam_mulai`/`jam_selesai` tetap diterima dan dicatat apa adanya. Urutan scan menentukan fase (pertama = masuk, kedua = selesai).
- **Tiga validasi tetap wajib dan tetap menolak scan** (sesuai aturan sebelumnya):
  1. **Jadwal pelajaran sesuai guru** (bukan jadwalnya → ditolak),
  2. **Kelas sesuai QR** (salah kelas → ditolak),
  3. **Koordinat dalam radius sekolah** (di luar radius → ditolak).
  Libur penuh dari `JadwalResolver` juga tetap menang.
- Guru **tidak boleh `alpa`** dan **tidak boleh `terlambat`**. Status yang dikenal guru: `hadir`, `sakit`, `izin`.
- Guru dapat **absen mandiri `sakit`/`izin` di portal guru**, **baik sehari penuh maupun per jam pelajaran (slot)**, tanpa pengajuan/approval, langsung tercatat + audit.
- Jika guru lupa scan akhir, **Admin dapat menutup slot** (ber-audit); **absensi manual piket/TU tetap ada** sebagai jalur penyelamatan & koreksi.

**Invariant lama yang dijaga:** `student_id` XOR `user_id`, unik per `(tanggal, target, mode)` pada `absensi` (siswa), QR siswa `S:<NISN>`, radius + audit koordinat manual, `Asia/Jakarta`, locale `id`, tidak menyentuh tabel `users`/role, tanpa `jurusan`, tanpa "izin keluar"/auto-kabur.

---

## 2. Fakta Kode Saat Ini (titik awal)

| Aspek | Kondisi sekarang | File |
|---|---|---|
| QR guru | `G:<user_id>` kartu guru; `jenis=guru` mengabaikan kelas; `tentukanStatus()` selalu `hadir` tanpa cek jadwal | `QrCodeParser.php`, `ScanController.php:107, 147, 277` |
| Koordinat | Sudah divalidasi untuk siswa & guru (`GeoLocationService::dalamRadius` + `PengaturanAbsensi`); koordinat manual butuh gate + `AbsensiKoordinatManualLog` | `ScanController.php:153-171` |
| Auto-alpa | Hanya `Student`; guru tidak pernah auto-alpa | `AutoAlpaService.php:27` |
| Guard status guru | `Absensi::booted::saving` baru melarang `terlambat`; `alpa` masih bisa masuk lewat manual/koreksi/impor | `app/Models/Absensi.php:93-107` |
| Absensi manual/koreksi/impor guru | `role:admin,guru`, alasan wajib, audit `absensi_koreksi_logs`; rekap/PDF/Excel guru memakai `absensi` (`user_id`) | `ManualAbsensiController.php`, `RekapService.php:544`, `routes/web.php:105` |
| Jadwal pelajaran (rekan tim) | `jadwal_pelajaran(hari, kelas_id, jam_pelajaran_id, mata_pelajaran_id)` → `jam_pelajaran(jam_mulai, jam_selesai, hari[], tipe, status)` & `mata_pelajaran.guru_id → gurus.user_id → users.id` | `app/Models/{JadwalPelajaran,JamPelajaran,MataPelajaran,Guru}.php` |
| Portal guru | Belum ada halaman absensi mandiri | `DashboardController.php:59` |

**Kesimpulan:** relasi `kelas → slot jam → mapel → guru` sudah ada, jadi verifikasi jadwal tidak butuh master baru. Yang perlu ditambah adalah **penyimpanan kehadiran per slot** (karena `absensi` tidak bisa menampung 2 scan × N slot per hari guru tanpa merusak aturan `mode` siswa).

---

## 3. Keputusan Desain

### D1. QR kelas = `K:<token acak>` (disetujui)
- Kolom baru `kelas.qr_token` (`string(32)->nullable()->unique()`), di-backfill `Str::random(16)` saat migrasi; `Kelas::qrKelasPayload()` → `'K:'.$this->qr_token`.
- `QrCodeParser::parseKelas(string): string`, regex `^K:([A-Za-z0-9]{8,32})$`; pesan gagal: `Format QR kelas tidak dikenali. Lapor ke piket.`
- Halaman admin kelas: tombol **Cetak QR Kelas** (kartu berisi nama kelas + QR) dan **Reset QR** (rotate token, QR lama otomatis invalid).
- **QR kartu guru `G:<user_id>` dihapus dari alur scan** (disetujui); `parseGuru()` tidak dipakai lagi.

### D2. Identitas guru dari akun login, scan hanya `role:guru` (disetujui)
- QR hanya meng-identifikasi **kelas**; guru yang tercatat selalu `$request->user()`.
- Admin/piket **tidak memindai QR kelas** untuk guru; mereka memakai absensi manual/koreksi yang teraudit. `piket_override` tidak berlaku di scan slot guru.

### D3. Tabel baru `absensi_guru_slot` — sumber kebenaran per jam pelajaran
Tidak memaksa data slot ke `absensi` (yang `mode`-nya `masuk|pulang` khusus siswa dan unik per tanggal).

| Kolom | Keterangan |
|---|---|
| `id`, `tanggal` (date) | Tanggal mengajar |
| `user_id` (FK `users`), `guru_id` (FK `gurus`, nullable) | Guru akun + snapshot kepegawaian |
| `kelas_id`, `mata_pelajaran_id`, `jam_pelajaran_id` | Konteks jadwal |
| `jam_mulai`, `jam_selesai` (time) | Snapshot jadwal (tetap terbaca bila master diubah) |
| `status` | `hadir\|sakit\|izin` (konstanta model; **tidak ada `terlambat`/`alpa`**) |
| `sumber` | `scan\|mandiri\|manual\|koreksi` |
| `waktu_masuk`, `waktu_selesai` (datetime, nullable) | Diisi scan pertama / scan kedua; null untuk slot `sakit`/`izin` |
| `latitude_masuk`, `longitude_masuk`, `latitude_selesai`, `longitude_selesai` | Koordinat tiap scan |
| `koordinat_manual` (bool), `alasan_koordinat`, `alasan` (nullable) | Audit koordinat manual & alasan sakit/izin |
| `created_by`, `updated_by`, `timestamps` | Audit |

- **Unique:** `(tanggal, user_id, jam_pelajaran_id)` — **satu sesi per guru per jam pelajaran per hari** (disepakati: satu guru tidak boleh mengajar 2 kelas pada jam yang sama karena jamnya bertabrakan).
- **Cakupan slot (disepakati):** hanya `jadwal_pelajaran` yang merujuk ke `jam_pelajaran` aktif bertipe `pelajaran`. Tidak ada slot khusus upacara/rapat; bila ada acara atau rapat dadakan, ditangani lewat **absensi manual / koreksi massal** yang sudah ada.
- Indeks: `(tanggal, user_id)`, `(kelas_id, tanggal)`.
- Slot `hadir` dianggap **lengkap** bila `waktu_masuk` **dan** `waktu_selesai` terisi.

### D4. Aturan dua scan (bebas waktu, validasi tetap ketat)
`AbsensiGuruSlotService::scan(User $guru, Kelas $kelas, Carbon $waktu, ...)`:

1. **Cari kelas** dari `qr_token` → tak ditemukan: tolak `Kode QR kelas tidak ditemukan. Lapor ke piket.`
2. **`JadwalResolver::resolve($waktu, $kelas->id, $kelas->tingkat_id)`** → `is_libur`: tolak pesan libur (libur penuh tetap menang).
3. **Koordinat** (`PengaturanAbsensi` + `GeoLocationService::dalamRadius`) → di luar radius: tolak `Scan ditolak. Lokasi Anda di luar radius sekolah.`; `koordinat_manual` wajib gate `absensi.manual_koordinat` + `AbsensiKoordinatManualLog` (sama seperti siswa).
4. **`JadwalPelajaranSlotResolver`** memastikan jadwal cocok:
   - `JadwalPelajaran` pada hari `$waktu`, `kelas_id` = kelas QR, join `jam_pelajaran` aktif (`tipe=pelajaran`) & `mata_pelajaran` aktif.
   - `mata_pelajaran.guru_id` → `gurus.user_id` = `$guru->id`, dan slot ini yang sedang dijalani guru (berdasarkan jadwal hari itu pada jam yang sesuai; bila beberapa slot berurutan, resolusi memakai slot yang belum lengkap / urutan terdekat sesuai `jam_mulai`).
   - **Slot di kelas itu untuk guru lain** → tolak: `Scan ditolak. Jadwal di kelas ini bukan milik Anda.`
   - **Guru ini punya jadwal di jam itu di kelas lain** → tolak: `Scan ditolak. Jadwal Anda saat ini di kelas <nama>.`
   - **Tidak ada jadwal mengajar pada jam itu** → tolak: `Scan ditolak. Tidak ada jadwal mengajar pada jam ini.`
   - **Bila karena data jadwal yang tidak valid ternyata ada >1 slot untuk guru pada jam yang sama** → tolak: `Jadwal mengajar Anda bentrok pada jam ini. Hubungi TU.` (pertahanan terhadap tabrakan data; lihat §6).
5. **Fase scan ditentukan dari urutan, bukan jendela waktu:**
   - Baris slot belum ada / `waktu_masuk` masih null → buat/isi `waktu_masuk`, `status=hadir`, `sumber=scan`, simpan koordinat scan pertama.
   - `waktu_masuk` ada, `waktu_selesai` masih null → isi `waktu_selesai`, simpan koordinat scan kedua.
   - Keduanya sudah terisi → tolak informatif: `Scan untuk jadwal ini sudah lengkap.` (bukan status `ditolak` pada rekap; hanya cegah duplikasi).
   - **Tidak ada pengecekan `jam_mulai`/`jam_selesai` untuk menerima/menolak scan**, sehingga tidak ada `terlambat` dan guru tidak dikekang waktu. Jam pada `absensi_guru_slot` tetap menyimpan snapshot jadwal untuk konteks laporan.
6. Toast sukses menyebut fase (Masuk/Selesai), kelas, mapel, dan waktu aktual.

### D5. Guru tidak boleh `alpa` — satu guard di model
```php
$statusGuruYangDiizinkan = [self::STATUS_HADIR, self::STATUS_SAKIT, self::STATUS_IZIN];
if ($untukGuru && ! in_array($absensi->status, $statusGuruYangDiizinkan, true)) {
    throw new InvalidArgumentException('Status guru hanya boleh hadir, sakit, atau izin.');
}
```
Menutup **semua** jalur lama (`ManualAbsensiRequest`, `KoreksiRequest`, `KoreksiMassalRequest`, `AbsensiImportService`) sekaligus; tambahkan pesan validasi Indonesia yang ramah di tiap request/service. `AutoAlpaService` tidak diubah + test regresi.

### D6. Absen mandiri sakit/izin di portal guru — dua cakupan (disetujui)
Route `role:guru`: `GET guru/absensi` & `POST guru/absensi/mandiri` (CSRF), menu sidebar guru. Target selalu `$request->user()->id`, `alasan` wajib, **tanpa approval**, teraudit.

| Cakupan | Penulisan | Perlakuan slot |
|---|---|---|
| **Sehari penuh** | 1 baris `absensi` (`mode=masuk`, `status=sakit\|izin`, `sumber=manual`, `keterangan=alasan`) + `absensi_koreksi_logs` (`field_diubah='created'`, `aktor_id=guru`) | Tandai seluruh slot terjadwal hari itu di `absensi_guru_slot` dengan status sama (dalam 1 transaksi). **Bila ada slot `hadir` yang sudah lengkap**, jangan timpa — tolak dengan arahan hubungi TU/koreksi. |
| **Per jam pelajaran (slot)** | 1 baris `absensi_guru_slot` untuk slot terpilih (`status=sakit\|izin`, `sumber=mandiri`, `alasan`, `created_by=guru`) | Tidak mengubah slot lain maupun entri harian; bila slot sudah ada → tolak (gunakan koreksi/admin). |

Bila jadwal pelajaran belum terisi, cakupan "sehari penuh" tetap berhasil lewat `absensi` tanpa membuat baris slot. Keduanya tidak memerlukan validasi jadwal/koordinat karena guru tidak datang.

### D7. Rekap guru & penanganan slot terlewat
- `RekapService::laporanGuru()` tetap membaca `absensi` untuk status harian dan **menggabungkan** `absensi_guru_slot` (satu titik turunan, tanpa double-count):
  - **Status harian:** `sakit`/`izin` bila ada entri harian; selain itu `hadir` bila ada minimal 1 slot `hadir` lengkap atau entri `hadir` manual/koreksi; **tidak ada `alpa`**.
  - **Metrik per jam pelajaran (baru):** `slot hadir lengkap / slot terjadwal` (plus rincian `sakit`/`izin` per slot), tampil di halaman rekap guru & PDF/Excel bila jadwal tersedia; bila belum ada jadwal → `-`.
- **Admin tutup slot (disetujui):** halaman koreksi slot guru untuk mengisi `waktu_selesai` (atau mengubah status slot) dengan `sumber=koreksi` + `absensi_koreksi_logs`; **absensi manual piket** tetap tersedia sebagai fallback. Tidak merombak UI koreksi massal existing.

### D8. Dampak ke fitur existing (antisipasi "komplikasi")
| Fitur | Dampak | Keputusan |
|---|---|---|
| Scan siswa | Tidak berubah (`S:<NISN>`, mode masuk/pulang, toleransi, GPS) | Lama tetap dipakai |
| `ScanController@scan` | `jenis=guru` dialihkan ke `AbsensiGuruSlotService`; `jenis=siswa` tetap | Pisah service, satu endpoint |
| Absensi manual piket | Tetap bisa input guru (`hadir`/`sakit`/`izin`), tanpa cek jadwal/QR | Jalur penyelamatan & koreksi |
| Koreksi & koreksi massal | Tetap pada `absensi`; tambah koreksi penutup slot | UI massal tidak dirombak |
| Impor guru | Tetap pada `absensi`, guard `alpa` aktif | Minimal perubahan |
| Rekap/PDF/Excel guru | Gabung `absensi` + `absensi_guru_slot` di `RekapService` | Satu titik penggabungan |
| Auto-alpa | Tetap siswa saja | Tidak diubah |
| Cetak kartu guru (`G:<user_id>`) | Tidak dipakai untuk scan lagi | Bisa ditinjau terpisah |

---

## 4. Urutan Implementasi (vertikal, setelah disetujui)

> `tasks/plan.md` dan `tasks/todo.md` masih memuat rencana MVP dengan review manusia yang belum dicentang, sehingga **tidak ditimpa**; daftar berikut jadi acuan task baru setelah review.

- **GQ1 · QR kelas** (S): migrasi `kelas.qr_token` + backfill, `Kelas::qrKelasPayload()`, `QrCodeParser::parseKelas()`, tombol cetak & reset QR di admin kelas. · `php artisan test --filter=QrKelasTest`, `migrate:fresh --seed`.
- **GQ2 · Resolver slot guru** (S): `JadwalPelajaranSlotResolver` + seluruh cabang penolakan (libur, kelas salah, jam salah, mapel bukan guru, jadwal belum terisi). · `php artisan test --filter=JadwalPelajaranSlotResolverTest`.
- **GQ3 · Tabel & service slot scan** (M): migrasi `absensi_guru_slot`, `AbsensiGuruSlotService` (scan pertama/kedua + koordinat + audit), integrasi `ScanController`/`ScanRequest` untuk `jenis=guru`. · `php artisan test --filter=ScanGuruQrKelasTest` + uji browser.
- **GQ4 · Guard "guru tidak alpa"** (S): `Absensi::booted::saving` + pesan validasi request/service + test regresi. · `php artisan test --filter=AbsensiGuruStatusTest`.
- **GQ5 · Portal absen mandiri guru** (M): route + request + view + menu sidebar, cakupan sehari penuh & per slot. · `php artisan test --filter=AbsensiMandiriGuruTest`.
- **GQ6 · Koreksi slot & rekap gabungan** (M): koreksi penutup slot admin + `RekapService::laporanGuru()` + tampilan/PDF/Excel. · `php artisan test --filter=RekapGuruTest`.
- **Checkpoint:** `php artisan test` seluruh suite, `npm run build`, `vendor/bin/pint`, demo end-to-end (cetak QR → 2 scan per slot → slot berikutnya → sakit mandiri harian/per slot → tutup slot admin → rekap).

---

## 5. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| QR kelas dipotret / dipalsukan dari luar kelas | Presensi tidak sah | Koordinat/radius **wajib di kedua scan**; token acak bisa di-reset; identitas guru dari login |
| Jadwal pelajaran belum terisi rekan tim | Scan guru ditolak semua | Pesan jelas + absensi manual piket tetap tersedia & teraudit |
| Guru lupa scan akhir / scan awal | Slot tidak lengkap → tidak dihitung hadir | Penolakan eksplisit + tutup slot admin / manual piket |
| Guru mengajar multi-slot sehari | Salah kunci unik → slot kedua ditolak | Kunci unik per `(tanggal, user_id, slot)` sehingga tiap slot punya siklus 2 scan sendiri |
| Tabrakan jadwal guru pada satu jam (2 kelas sekaligus) | Tidak boleh terjadi; resolutor bisa ragu kelas mana yang discan | Kunci unik `(tanggal,user_id,jam_pelajaran_id)` + deteksi >1 slot → tolak dengan pesan hubungi TU; disarankan modul `jadwal_pelajaran` rekan tim menambah validasi bentrok guru saat simpan (§6) |
| Dua sumber data (`absensi` + `absensi_guru_slot`) | Double-count di rekap | Satu fungsi turunan di `RekapService`; tes regresi status harian |
| Sakit/izin sehari penuh bentrok dengan slot `hadir` | Data tidak konsisten | Tidak menimpa slot lengkap; tolak & arahkan ke TU/koreksi |
| Self-absen sakit/izin tanpa approval | Penyalahgunaan | Diri sendiri, wajib alasan, audit, bisa dikoreksi admin |

---

## 6. Koordinasi dengan Modul Jadwal Pelajaran (rekan tim)

1. **Validasi bentrok guru (disepakati tidak boleh):** `jadwal_pelajaran` saat ini hanya punya `unique(hari, kelas_id, jam_pelajaran_id)` dan **belum** menolak bila `mata_pelajaran.guru_id` yang sama dipakai di 2 kelas pada `hari` + `jam_pelajaran_id` sama. Disarankan rekan tim menambahkan validasi ini saat simpan jadwal. Di sisi absensi, `absensi_guru_slot` memakai `unique(tanggal, user_id, jam_pelajaran_id)` dan `JadwalPelajaranSlotResolver` menolak bila menemukan >1 slot untuk guru yang sama pada jam itu (`Jadwal mengajar Anda bentrok pada jam ini. Hubungi TU.`).
2. **Cakupan slot (disepakati):** `JadwalPelajaranSlotResolver` hanya memproses `jam_pelajaran` aktif bertipe `pelajaran`. Acara/rapat dadakan **tidak** dibuat slot khusus, melainkan ditangani lewat **absensi manual / koreksi massal** yang sudah ada — sehingga resolutor tetap sempit dan deterministik.

**Status rancangan:** GQ1–GQ6 sudah diimplementasi dan terverifikasi (374 test hijau, `npm run build`, pint, cek browser) pada 29 Des 2026.
