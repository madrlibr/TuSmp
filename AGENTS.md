# TU SMPN 3 Cipatat — Panduan Agen

Sistem Informasi Tata Usaha SMPN 3 Cipatat: portal publik sekolah + aplikasi internal (Admin/Guru/Tendik/Siswa) berbasis Laravel + Blade. Baca file ini saja di awal sesi; jangan jelajahi ulang seluruh repo. Untuk tugas spesifik, baca **1 file template sejenis** (lihat §8) lalu tiru polanya.

## 1. Stack & Perintah

| Aspek | Nilai |
|---|---|
| Backend | PHP ^8.2, Laravel 12 (`laravel/breeze`), `barryvdh/laravel-dompdf`, `bacon/bacon-qr-code` |
| Frontend | Blade murni (tanpa SPA), Vite 6, Tailwind CSS **3** (`tailwind.config.js` + PostCSS — jangan migrasi ke v4/@tailwindcss/vite yang ikut terinstall), Alpine.js 3, SweetAlert2, `@zxing/browser` (scan QR) |
| Font | Figtree via bunny.net (400/500/600; publik +700) |
| DB | `.env` lokal: MySQL. `.env.example`: SQLite. Test mengikuti `.env` (`phpunit.xml` tidak men-override DB) |
| Locale | `id` / `id_ID` (`.env.example`) |

```bash
composer run dev        # server+queue+pail+vite sekaligus (concurrently)
php artisan serve       # atau manual: npm run dev (Vite)
npm run build           # build aset (wajib jika CSS/JS disentuh)
php artisan test --filter=KelasManagementTest   # test terarah; tanpa filter = semua
vendor/bin/pint         # format PHP (Laravel preset)
php artisan migrate:fresh --seed                # reset + seed dasar
php artisan db:seed --class=AbsensiDemoSeeder   # data demo UI, JANGAN produksi, tidak masuk DatabaseSeeder
```

Akun seed (password `password`): `admin@`, `guru@`, `tendik@`, `siswa@tusmp.sch.id`.

## 2. Peta Direktori

```
app/Http/Controllers/  Admin/ (TU, CRUD), Absensi/ (scan, koreksi, rekap…), Siswa/ (portal), Auth/ (Breeze), DashboardController, ProfileController
app/Http/Requests/     Absensi/*FormRequest* (validasi + pesan Indonesia); Admin pakai validasi inline di controller
app/Models/            User, Student, Kelas, Tingkat, Absensi, KalenderLibur, JadwalHarian/Khusus, TahunAjaran, PengaturanAbsensi, SchoolProfile/Banner, Berita, GaleriSekolah, Alumni, StudentEnrollment, StudentDocument(+Submission), log-model absensi
app/Services/          Absensi/ (JadwalResolver, Scan, Rekap, GeoLocation, QrCodeParser, KartuSiswa, AutoAlpa, Notifikasi, Import, KoreksiMassal…), Akademik/ (AcademicYearService, PromosiKelasService), StudentDataService
app/Support/           AvatarImageHelper, StudentSpreadsheetHelper (helper statis)
app/Console/Commands/  absensi:auto-alpa (scheduler tiap menit), absensi:notifikasi-orang-tua (dailyAt 16:00) — terdaftar di bootstrap/app.php
app/Http/Middleware/   EnsureUserHasRole (alias `role`)
resources/views/       layouts/, components/ (Breeze), admin/, absensi/{admin,guru}/, siswa/, students/ (partials form siswa), auth/, components/welcome.blade.php (halaman publik)
routes/web.php         SELURUH route aplikasi (+ closure halaman publik `/` & dashboard tendik)
database/factories/    User (ada state `withRole()`), Student, Kelas, Tingkat, StudentDocument
tests/Feature/         Admin/, Guru/, Siswa/, Auth/ — cerminkan folder ini untuk test baru
docs/rancangan-absensi-smp.md  dokumen rancangan domain absensi (baca hanya jika menyentuh aturan absensi)
```

Jangan baca `vendor/`, `node_modules/`, `storage/`, `public/build/`, `referensi/` kecuali diminta.

## 3. Role, Route, dan Akses

Role di `App\Models\User`: konstanta `ROLE_ADMIN='admin'`, `ROLE_GURU='guru'`, `ROLE_TENDIK='tendik'`, `ROLE_SISWA='siswa'`; helper `hasRole(string|array)`, `roleLabel()`, `dashboardRouteName()`. Middleware: `->middleware('role:'.User::ROLE_ADMIN)` (bisa banyak: `role:admin,guru`; gagal → abort 403 pesan Indonesia). Semua route internal: `auth` + `verified`. `/dashboard` me-redirect ke dashboard per-role.

| Role | Route utama | Catatan |
|---|---|---|
| Publik | `/` (closure di `web.php` → `welcome` → `<x-welcome>`) | Banner, berita, agenda, galeri, statistik dari model; tombol login |
| Admin | `admin.dashboard`, grup `admin.*` (prefix `/admin`): users, students (+orang-tua/pendidikan/kegemaran/berkas per siswa), kelas, tingkat, documents, profile_sekolah (+banner/berita/galeri), tahun-ajaran, jadwal-harian, kalender-libur, pengaturan-lokasi, cetak-kartu-masal, naik-kelas, alumni | CRUD TU penuh |
| Admin+Guru | `absensi.scan`, `absensi.manual`, `absensi.koreksi.*`, `admin.koreksi-massal.*`, `admin.rekap.*`, `admin.absensi-import.*` | Nama route rekap/koreksi-massal/import tetap berprefix `admin.` walau bisa guru — jangan rename |
| Guru | `guru.dashboard` (`DashboardController@guru`) | |
| Tendik | `tendik.dashboard` (closure, kartu statis) | Belum ada modul CRUD khusus |
| Siswa | `siswa.dashboard`, grup `siswa.data.*`, `siswa.absensi*`, `siswa.berkas.*` | Hanya data miliknya (`StudentDataService::resolveForUser`) |

## 4. Invariant Domain (JANGAN dilanggar)

**Tahun ajaran & siswa**
- `TahunAjaran` aktif = penentu enrolmen. `Student` punya global scope `active_tahun_ajaran`: hanya siswa ber-`StudentEnrollment` status `aktif` di tahun ajaran aktif (scope nonaktif bila tak ada tahun aktif). Query alumni/riwayat lintas tahun/seed wajib sadar scope ini (`withoutGlobalScopes()` bila perlu).
- `Student::created/updated/deleted` otomatis sinkron `StudentEnrollment` + memanggil `AcademicYearService::syncKelasCounts()`; hapus Student ikut menghapus link `User` role siswa + avatar.
- `Student->nama` adalah **accessor dari `users.name`** (via `user_id`) — nama siswa tidak disimpan di tabel `students`. Field `Student` sangat lebar (identitas+NISN/NIK/KK, alamat, orang tua/wali *3, pendidikan, PIP/KIP, kegemaran, prestasi) — opsi enum sebagai konstanta model (`AGAMA_OPTIONS`, dst).

**Absensi** (`App\Models\Absensi`, tabel `absensi`)
- Tepat satu target: `student_id` XOR `user_id` (guru) — divalidasi di `booted::saving`, pelanggaran me-lempar `InvalidArgumentException`. Guru **tidak boleh** berstatus `terlambat`.
- Konstanta wajib dipakai (jangan string literal): mode `MODE_MASUK/MODE_PULANG`; status `hadir|terlambat|sakit|izin|alpa`; sumber `scan|manual|koreksi|scheduler|import`. Unik per orang+tanggal+mode via scope `entry()` (wajib `whereDate` — SQLite menyimpan date sebagai datetime).
- Jadwal efektif dari `JadwalResolver` (final, pure) dengan preseden: `libur_penuh` (selalu menang) → jadwal khusus (spesifik: `kelas` > `tingkat` > `seluruh`; >1 khusus se-cakupan di tanggal sama → `JadwalBentrokException`) → jadwal harian per hari (`senin`…`minggu`). Aturan bisnis lain (toleransi, jam pulang, auto-alpa) hanya di `Services/Absensi/*` — controller tidak menghitung ulang.
- QR kanonik: `S:<NISN>` (`QrCodeParser`, regex `^S:(\d+)$`); pola kartu lama dari `config/absensi.php:qr_legacy_patterns` (saat ini kosong).
- Geolokasi: titik sekolah + radius izin dari `PengaturanAbsensi`; scan di luar radius hanya boleh via koordinat manual (`koordinat_manual=1`) yang **wajib** `alasan` + tercatat di log `AbsensiKoordinatManualLog`. Koreksi/impor mengubah data selalu menulis log audit (`AbsensiKoreksiLog`, `AbsensiImportLog`, `NotifikasiKehadiranLog`).
- Notifikasi orang tua: email bila `alpa+terlambat` ≥ ambang dalam rentang hari (`config/absensi.php:notifikasi`), ke `students.email`.

**Lainnya**: `SchoolProfile::current()` = profil tunggal halaman publik. Avatar: selalu lewat `AvatarImageHelper` (file + thumbnail), tampilkan `avatarThumbUrl()` di list/sidebar, fallback inisial 2 huruf (`initials()`).

## 5. Konvensi Backend (PHP)

- **Controller**: typed return (`View`/`RedirectResponse`), route-model binding, docblock Inggris per method. CRUD Admin meniru `Admin\KelasController`: query lean (`->select([...kolom])`, `with()` kolom terbatas), `when()` untuk search/filter, urutan deterministik (`orderBy(...)->orderBy('id')`), `paginate(10)->withQueryString()`. Validasi inline `$request->validate([... Rule::unique(...)->ignore($id) ...])` dengan pesan Indonesia; `trim()` input & ubah `''`→`null` untuk nullable sebelum validasi. Fitur kompleks/absensi → `FormRequest` (`app/Http/Requests/Absensi/*`, `authorize()=true`, pesan Indonesia di `messages()`).
- **Redirect sukses**: `->with('toast_success', '...berhasil...')` (`toast_error` untuk gagal); pertahankan filter index lewat hidden input `filter_search/filter_*/filter_page` + helper `redirectFilters()`; link Edit dari index membawa `search/filter/page` sebagai query.
- **Model**: `$fillable` eksplisit, `casts()` method (bukan properti `$casts`), konstanta untuk semua nilai enum/status, relasi typed (`BelongsTo/HasMany`), helper label `*Label()`, scope `scope*`. Nama model campuran dipertahankan apa adanya: Indonesia (`Kelas`, `Absensi`, `TahunAjaran`…) & Inggris (`Student`, `User`, `SchoolProfile`) — jangan rename/migrasikan istilah.
- **Service**: logika domain di `app/Services/{Absensi,Akademik}`; class tanpa state dibuat `final`; dependensi via constructor `private readonly`. Controller hanya orkestrasi.
- Format: Pint/Laravel preset, 4 spasi, LF (`.editorconfig`). Docblock method Inggris; komentar domain Indonesia seperlunya. Identifier domain memakai istilah Indonesia (`nama_kelas`, `tahun_ajaran_id`); identifier generik Laravel memakai Inggris.

## 6. Frontend, Blade & Design System

Prinsip: **tidak ada warna/komponen baru**. Salin persis kelas dari halaman sejenis terdekat.

**Palet & token**
- Internal (app): biru `blue-800 #1e40af` (primary/aktif/sidebar), hover `blue-900`; teks `slate-900/800/600/500`; latar halaman `slate-50`, kartu `white`; ring/border `slate-200`, ring kartu `ring-slate-200/80`; bahaya `red-600/red-50/red-200`; sukses `emerald-600`.
- Publik (`welcome`): alias biru `sea-*` (=skala blue Tailwind di `tailwind.config.js`, `sea-950 #172554` untuk heading/CTA gelap) + aksen kuning `sun-400 #fbbf24` (hover `sun-300`). Jangan campur `sea-*` ke halaman internal dan sebaliknya.
- Bentuk: kartu `rounded-xl ring-1 ring-slate-200/80 shadow-xs`; tombol/input `rounded-lg`; transisi `duration-150`; angka `tabular-nums`; radius besar hanya publik (`rounded-2xl`).

**Layout**
- Halaman internal: `<x-app-layout>` + `<x-slot name="header">` (judul `text-2xl font-semibold tracking-tight`) + opsional `<x-slot name="breadcrumb">`. Layout menyediakan sidebar biru `bg-blue-800` (khusus siswa: sidebar putih, header profil biru solid `rounded-b-[2rem]`), topbar putih sticky `h-14`, breadcrumb, command palette **Ctrl+K**, dan `<x-toast-alerts/>`. **Menu navigasi hidup di `layouts/app.blade.php`** (file besar, inline per-role dengan `aria-current="page"` + `request()->routeIs(...)`) — menambah menu = edit file itu; `layouts/navigation.blade.php` adalah sisa Breeze dan tidak dipakai. Jangan mengubah id `tu-sidebar`/`tu-app-shell` (palette & test bergantung padanya).
- Publik: `components/welcome.blade.php` — satu-satunya halaman resmi `/`; wadah `mx-auto max-w-[90rem] px-4 sm:px-6 lg:px-8`, section `py-20 lg:py-24 scroll-mt-24`, eyebrow `text-xs font-semibold uppercase tracking-[0.22em]`, skip-link, carousel banner Alpine (hormati `prefers-reduced-motion`).

**Komponen & pola form/tabel (copy dari `admin/kelas/*`)**
- Form CRUD dipisah halaman: `index/create/edit` + partial `_form.blade.php` bersama. Kelas input baku:

  ```
  label:  mb-1.5 block text-sm font-medium text-slate-800       (id: prefix-entitas, e.g. kelas-nama)
  field:  block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900
          ring-1 ring-inset ring-slate-200 placeholder:text-slate-400
          focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800
  error:  @error → <p class="mt-1.5 text-xs text-red-600">  (nilai: old('x', $model->x ?? '') + @selected)
  ```
  Komponen Breeze (`<x-text-input>`, `<x-primary-button>`) bergaya `gray/indigo` lama — **jangan** dipakai untuk halaman admin baru; pakai markup di atas. Tombol simpan `h-9 bg-blue-800 hover:bg-blue-900`, Batal = link border `slate-200 bg-white`. Footer form: `flex justify-end gap-2.5 border-t border-slate-200 pt-4`.
- Index: toolbar search (`h-9 bg-slate-50` + ikon cari) + filter select (`onchange=form.submit()`) + tombol Cari/Reset + total (`tabular-nums`); tabel `w-full text-sm` header `bg-slate-50/80 text-xs text-slate-600`, baris `hover:bg-blue-50/40`, badge `rounded-full bg-blue-50 text-blue-800 ring-1 ring-inset ring-blue-800/20`, aksi Edit/Hapus `h-8 text-xs` (Edit border slate, Hapus border red), empty-state satu baris `colspan` teks tengah, footer paginasi `Menampilkan X–Y dari Z` + `{{ $list->links() }}`. Aksi massal (checkbox per baris + bar + hapus terpilih/semua) meniru pola `admin/kelas/index` termasuk id `select-all-{entitas}`, `{entitas}-row-checkbox`.
- Ikon: SVG inline gaya Lucide — `viewBox 24`, `stroke=currentColor stroke-width=1.75 stroke-linecap/linejoin=round`, ukuran `size-4` (sub `size-3.5`), selalu `aria-hidden="true"`. Tidak ada library ikon.
- JS: Alpine `x-data` inline adalah gaya rumah; halaman kompleks memakai `<script>` IIFE di akhir body dengan id elemen yang stabil. Global tersedia: `window.Swal`, `window.Toast`/`showToast(icon,title)`, `window.ScanKamera.init()` (dari `resources/js/scan-kamera.js`). Hapus destruktif **wajib** konfirmasi SweetAlert (normal `#1e40af`, destruktif `#dc2626`; hapus-semua = konfirmasi ganda) dengan fallback `confirm()` bila Swal absen. Feedback hasil aksi hanya lewat flash `toast_success/toast_error` (dirender `<x-toast-alerts/>`) — jangan buat alert/banner flash manual baru.
- Aksesibilitas selalu: `label for`↔`id`, `aria-label` pada kontrol ikon, `aria-current`, `scope="col"`, `aria-invalid` bila error, `focus-visible:outline...offset-2` pada elemen interaktif, tombol selalu `cursor-pointer`, Escape menutup overlay, hormati `prefers-reduced-motion`. Scrollbar global disembunyikan (`app.css`) — jangan menambah scrollbar terlihat. Dark mode: konfigurasi `class` ada, tetapi UI internal pada dasarnya terang — jangan tambahkan varian `dark:` baru.

## 7. Testing

- PHPUnit 11; Feature test `use RefreshDatabase`, buat user via `User::factory()->withRole(User::ROLE_…)`, asersi khas: `assertForbidden` untuk role salah, `assertSee` teks UI/sidebar, `assertSessionHas('toast_success')`, `assertDatabaseHas/Missing`. Nama test `test_snake_case` deskriptif (boleh Inggris, seperti `KelasManagementTest`). Folder test meniru domain: `Feature/Admin`, `Feature/Guru`, `Feature/Siswa`. Fitur baru wajib menyertakan/memutakhirkan test sejenis.
- Factory hanya ada untuk User/Student/Kelas/Tingkat/StudentDocument; model lain dibuat langsung di test.
- Verifikasi perubahan: `php artisan test --filter=<TestTerkait>` (atau file test terdekat), `npm run build` bila aset berubah, `vendor/bin/pint` untuk PHP baru. Hati-hati: test menempel pada teks UI, id sidebar, id elemen bulk-delete — ubah dengan sadar.

## 8. Protokol Kerja Agen (hemat token)

1. Mulai dari file ini; **grep/glob terarah** (nama route/model/kelas), baca 1 template kanonis per jenis tugas:
   - CRUD admin TU → `app/Http/Controllers/Admin/KelasController.php` + `resources/views/admin/kelas/{index,_form,create,edit}.blade.php`
   - Absensi/validasi kompleks → `app/Http/Requests/Absensi/ScanRequest.php` + `app/Services/Absensi/JadwalResolver.php`
   - Halaman publik → `resources/views/components/welcome.blade.php` (+closure `/` di `routes/web.php`)
   - Portal siswa → `app/Http/Controllers/Siswa/*` + `resources/views/siswa/`
2. Diff sekecil mungkin; ikuti gaya file tetangga persis; tanpa refactor/rename di luar tugas; tanpa dependensi baru kecuali perlu.
3. Semua teks UI, pesan validasi, toast, dan pesan error memakai **Bahasa Indonesia** yang sudah ada sebagai rujukan nada (kalimat lengkap, sopan).
4. Jangan menyentuh `.env`, `composer.lock`/`package-lock.json` tanpa kebutuhan; jangan commit aset `public/build`.
5. Selesai selalu verifikasi (§7) dan laporkan file berubah + hasil test secara ringkas.

## 9. Larangan Cepat

- Jangan rename route name, konstanta status/mode `Absensi`, format QR `S:<NISN>`, kunci session `toast_success/toast_error`, atau id sidebar (`tu-sidebar`, `sidebar-*-dropdown`) — route, test, Alpine palette, dan JS halaman bergantung padanya.
- Jangan query `Student` untuk data non-aktif tanpa mempertimbangkan global scope §4.
- Jangan hitung ulang aturan jadwal/toleransi di controller/Blade — selalu lewat `Services/Absensi`.
- Jangan pakai komponen Breeze lama untuk UI baru (§6), jangan tambah palet/gradien/font baru, jangan ubah `layouts/app.blade.php` di luar kebutuhan menu/layout.
- Jangan jalankan `AbsensiDemoSeeder` di produksi dan jangan masukkan ke `DatabaseSeeder` (merusak determinisme test).
