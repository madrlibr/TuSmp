<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pratinjau Cetak Masal Kartu Siswa - {{ $kelasLabel }} ({{ $siswas->count() }} Siswa)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <style>
        * {
            font-family: 'Plus Jakarta Sans', sans-serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            box-sizing: border-box;
        }
        @page {
            size: A4 portrait;
            margin: 6mm 6mm 6mm 6mm;
        }
        @media print {
            .no-print,
            .swal2-container {
                display: none !important;
            }
            body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .a4-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 0 0 0 !important;
                padding: 0 !important;
                width: 100% !important;
                page-break-after: always !important;
                break-after: page !important;
            }
            .card-kts-front,
            .card-kts-back,
            .card-kts-id1-front,
            .card-kts-id1-back {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }

        /* Lembar Fisik A4 untuk Cetak Massal */
        .a4-sheet {
            width: 198mm;
            min-height: 284mm;
            background: #ffffff;
            margin: 0 auto 32px auto;
            padding: 4mm 2.5mm;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            page-break-after: always;
            break-after: page;
        }

        /* GRID 2x5: STANDAR KTS ID-1 (Ukuran Asli 85.6mm x 54mm) - 10 Kartu per Lembar A4 */
        .grid-2x5 {
            display: grid;
            grid-template-columns: repeat(2, 85.6mm);
            grid-auto-rows: 54mm;
            gap: 3.5mm 5mm;
            justify-content: center;
            width: 100%;
        }

        /* Kartu Standar KTS ID-1 Depan (85.6mm x 54mm - Rasio 1.58 : 1) */
        .card-kts-id1-front {
            width: 85.6mm;
            height: 54mm;
            max-width: 85.6mm;
            max-height: 54mm;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 5px 8px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* Kartu Standar KTS ID-1 Belakang (85.6mm x 54mm) */
        .card-kts-id1-back {
            width: 85.6mm;
            height: 54mm;
            max-width: 85.6mm;
            max-height: 54mm;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: row;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* GRID 3x4: 3 Kolom x 4 Baris (12 Kartu/Lembar - Proporsional Lanskap, Tidak Kotak) */
        .grid-3x4 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            grid-auto-rows: 40mm;
            gap: 3mm 2.5mm;
            width: 100%;
        }

        /* Kartu Depan Kompak 3x4 (Rasio 1.56 : 1 - Persegi Panjang, Bukan Kotak) */
        .card-kts-front {
            width: 100%;
            height: 40mm;
            max-height: 40mm;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 3.5px 6px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* Kartu Belakang Kompak 3x4 */
        .card-kts-back {
            width: 100%;
            height: 40mm;
            max-height: 40mm;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: row;
            page-break-inside: avoid;
            break-inside: avoid;
        }
    </style>
</head>
<body 
    class="bg-slate-100 min-h-screen p-3 sm:p-6 text-slate-800"
    x-data="{
        format: '{{ $format ?: 'front' }}',
        layout: '{{ $layout ?: 'grid3x4' }}',

        showFront() {
            return this.format === 'both' || this.format === 'front';
        },

        showBack() {
            return this.format === 'both' || this.format === 'back';
        }
    }"
>

    {{-- TOP STICKY ACTION BAR (NO PRINT) --}}
    <header class="no-print sticky top-3 z-50 max-w-5xl mx-auto mb-6 bg-white/95 backdrop-blur-md p-3.5 sm:p-4 rounded-xl shadow-lg border border-slate-200/90 transition-all">
        <div class="flex flex-wrap items-center justify-between gap-3">
            
            {{-- Info & Back Button --}}
            <div class="flex items-center gap-3">
                <a 
                    href="{{ route('admin.cetak-kartu-masal.index') }}" 
                    class="h-9 w-9 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 flex items-center justify-center transition"
                    title="Kembali ke Pemilihan Siswa"
                >
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                </a>
                <div>
                    <h2 class="text-xs sm:text-sm font-bold text-slate-900 flex items-center gap-2">
                        <span>Pratinjau Cetak: {{ $kelasLabel }}</span>
                        <span class="rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-bold text-blue-700 border border-blue-200">
                            {{ $siswas->count() }} Siswa
                        </span>
                        <span x-show="layout === 'grid2x5'" class="hidden sm:inline-block rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-bold text-blue-800 border border-blue-200">
                            Standar KTS ISO ID-1: 85.6 &times; 54 mm (10 Kartu/Lembar)
                        </span>
                        <span x-show="layout === 'grid3x4'" class="hidden sm:inline-block rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">
                            Format Lembar: 3 ke Kanan &bull; 4 ke Bawah (12 Kartu/Lembar)
                        </span>
                        <span x-show="layout === 'pair'" class="hidden sm:inline-block rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">
                            Pratinjau Satuan (2 Kolom)
                        </span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        {{ $kelasLabel }} &bull; Standar KTS Lembar A4
                    </p>
                </div>
            </div>

            {{-- Mode Controls & Actions --}}
            <div class="flex flex-wrap items-center gap-2">
                
                {{-- Format Sisi Selector --}}
                <div class="flex items-center rounded-lg bg-slate-100 p-1 text-[11px] font-semibold text-slate-600">
                    <button 
                        type="button" 
                        @click="format = 'front'"
                        :class="format === 'front' ? 'bg-white text-blue-700 shadow-xs font-bold' : 'hover:text-slate-900'"
                        class="rounded px-2.5 py-1.5 transition"
                    >
                        Hanya Depan
                    </button>
                    <button 
                        type="button" 
                        @click="format = 'both'"
                        :class="format === 'both' ? 'bg-white text-blue-700 shadow-xs font-bold' : 'hover:text-slate-900'"
                        class="rounded px-2.5 py-1.5 transition"
                    >
                        Depan & Belakang
                    </button>
                    <button 
                        type="button" 
                        @click="format = 'back'"
                        :class="format === 'back' ? 'bg-white text-blue-700 shadow-xs font-bold' : 'hover:text-slate-900'"
                        class="rounded px-2.5 py-1.5 transition"
                    >
                        Hanya Belakang
                    </button>
                </div>

                {{-- Tata Letak Selector --}}
                <div class="flex flex-wrap items-center rounded-lg bg-slate-100 p-1 text-[11px] font-semibold text-slate-600">
                    <button 
                        type="button" 
                        @click="layout = 'grid2x5'"
                        :class="layout === 'grid2x5' ? 'bg-white text-blue-700 shadow-xs font-bold' : 'hover:text-slate-900'"
                        class="rounded px-2.5 py-1.5 transition"
                        title="Standar KTS ID-1 (85.6x54 mm) - 10 Kartu per Lembar A4 (Ukuran Asli Dompet/Holder)"
                    >
                        Standar KTS (85.6x54 mm)
                    </button>
                    <button 
                        type="button" 
                        @click="layout = 'grid3x4'"
                        :class="layout === 'grid3x4' ? 'bg-white text-blue-700 shadow-xs font-bold' : 'hover:text-slate-900'"
                        class="rounded px-2.5 py-1.5 transition"
                        title="3 Kolom x 4 Baris (12 Kartu per Lembar A4)"
                    >
                        3x4 (12/Lembar)
                    </button>
                    <button 
                        type="button" 
                        @click="layout = 'pair'"
                        :class="layout === 'pair' ? 'bg-white text-blue-700 shadow-xs font-bold' : 'hover:text-slate-900'"
                        class="rounded px-2.5 py-1.5 transition"
                        title="Tampilan 2 Kolom"
                    >
                        2 Kolom
                    </button>
                </div>

                {{-- Tombol Download PDF --}}
                <button 
                    id="btn-download-pdf" 
                    onclick="downloadMassPDF()" 
                    class="inline-flex items-center gap-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 px-3.5 py-2 text-xs font-bold text-white shadow-sm active:scale-95 transition-all"
                    title="Unduh seluruh kartu siswa dalam satu berkas PDF (Hanya kartu dalam grid 3x4)"
                >
                    <i class="fa-solid fa-file-pdf"></i>
                    <span>Download PDF</span>
                </button>

                {{-- Tombol Cetak / Print --}}
                <button 
                    onclick="window.print()" 
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-700 shadow-xs active:scale-95 transition-all"
                    title="Cetak langsung ke printer atau print dialog browser"
                >
                    <i class="fa-solid fa-print text-slate-600"></i>
                    <span>Cetak Sekarang</span>
                </button>
            </div>

        </div>
    </header>

    {{-- PRINT CONTAINER (DOKUMEN UTAMA YANG TERCETAK/DIUNDUH SEBAGAI PDF) --}}
    <main class="max-w-5xl mx-auto" id="print-document">
        
        @if($siswas->isEmpty())
            <div class="no-print rounded-xl bg-white p-12 text-center border border-slate-200">
                <i class="fa-solid fa-id-card text-4xl text-slate-300 mb-3 block"></i>
                <h3 class="text-sm font-bold text-slate-800">Tidak Ada Siswa yang Dipilih</h3>
                <p class="text-xs text-slate-500 mt-1">Silakan kembali dan pilih minimal satu siswa untuk mencetak kartu.</p>
                <a href="{{ route('admin.cetak-kartu-masal.index') }}" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-blue-700 px-4 py-2 text-xs font-bold text-white">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Pilih Siswa</span>
                </a>
            </div>
        @else

            {{-- ======================================================== --}}
            {{-- TATA LETAK UTAMA: GRID 2x5 (STANDAR KTS ID-1 ASLI 85.6 x 54 mm) --}}
            {{-- 10 KARTU PER LEMBAR A4 (2 KE KANAN, 5 KE BAWAH)           --}}
            {{-- ======================================================== --}}
            <div x-show="layout === 'grid2x5'" class="space-y-8">
                
                @php
                    $chunks2x5 = $siswas->chunk(10);
                @endphp

                @foreach($chunks2x5 as $pageIndex => $chunk)
                    
                    {{-- SHEET DEPAN (FRONT SIDE) --}}
                    <div x-show="showFront()" class="a4-sheet sheet-side-front">
                        <div class="grid-2x5">
                            @foreach($chunk as $siswa)
                                @php
                                    $namaKelas = $kelasById[$siswa->kelas_id] ?? $siswa->kelas?->nama_kelas ?? ($kelasLabel ?? 'X Reguler');
                                    $namaJurusan = $siswa->jurusan ?: ($siswa->kelas?->kejuruan?->nama ?? ($siswa->kelas?->jurusan?->nama ?? 'Semua Kejuruan'));
                                    $emailSiswa = $siswa->email ?: (strtolower(str_replace(' ', '', $siswa->nama_panggilan ?: 'siswa')) . '@smknurulislam.sch.id');
                                    $teleponSiswa = $siswa->telepon ?: '-';
                                @endphp

                                <div class="card-kts-id1-front">
                                    {{-- Watermark Logo Sekolah --}}
                                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-[0.04] overflow-hidden">
                                        @if($profilSekolah->logo_url ?? null)
                                            <img src="{{ $profilSekolah->logo_url }}" class="w-40 h-40 object-contain" alt="" />
                                        @else
                                            <i class="fa-solid fa-graduation-cap text-[100px] text-slate-900"></i>
                                        @endif
                                    </div>

                                    {{-- Sudut Geometris Navy Khas KTS --}}
                                    <svg class="absolute top-0 right-0 w-16 h-16 pointer-events-none z-0" viewBox="0 0 100 100" fill="none">
                                        <polygon points="30,0 100,0 100,70" fill="#0b2545" />
                                        <polygon points="12,0 22,0 100,78 100,88" fill="#0b2545" />
                                    </svg>
                                    <svg class="absolute bottom-0 right-0 w-16 h-16 pointer-events-none z-0" viewBox="0 0 100 100" fill="none">
                                        <polygon points="30,100 100,100 100,30" fill="#0b2545" />
                                        <polygon points="12,100 22,100 100,22 100,12" fill="#0b2545" />
                                    </svg>

                                    {{-- Header: Logo & Nama Sekolah --}}
                                    <div class="relative z-10 flex items-center gap-2 border-b border-slate-100 pb-1 pr-8">
                                        <div class="h-7 w-7 shrink-0 flex items-center justify-center">
                                            @if($profilSekolah->logo_url ?? null)
                                                <img src="{{ $profilSekolah->logo_url }}" class="h-full w-full object-contain" alt="Logo" />
                                            @else
                                                <i class="fa-solid fa-graduation-cap text-[#0b2545] text-sm"></i>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <h4 class="text-[9.5px] font-black uppercase tracking-wide text-[#0b2545] leading-tight truncate">
                                                {{ $profilSekolah->nama_sekolah ?? 'SMK NURUL ISLAM CIANJUR' }}
                                            </h4>
                                            <p class="text-[6px] text-slate-400 font-bold uppercase tracking-wider">KARTU TANDA PESERTA DIDIK</p>
                                        </div>
                                    </div>

                                    {{-- Badan Kartu: susunan vertikal (portrait) --}}
                                    <div class="relative z-10 flex flex-col items-center gap-1 my-auto py-0.5">
                                        <div class="w-full flex items-center gap-2">
                                            <div class="h-10 w-8 shrink-0 rounded-sm border border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden">
                                                @if(($siswa->foto ?? null))
                                                    <img src="{{ str_starts_with($siswa->foto, 'http') ? $siswa->foto : asset('storage/'.$siswa->foto) }}" class="h-full w-full object-cover" alt="Foto" />
                                                @else
                                                    <span class="text-[11px] font-black text-[#0b2545]">{{ strtoupper(substr($siswa->nama ?: 'S', 0, 1)) }}</span>
                                                @endif
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <h3 class="text-[10px] font-black text-[#0b2545] tracking-tight leading-tight truncate">
                                                    {{ $siswa->nama }}
                                                </h3>
                                                <p class="text-[7.5px] font-bold text-blue-700 truncate leading-tight">
                                                    {{ $namaJurusan }}
                                                </p>
                                                <div class="flex items-center justify-between gap-2 pt-0.5 text-[7px]">
                                                    <span class="text-slate-400">Kelas: <span class="font-bold text-slate-800">{{ $namaKelas }}</span></span>
                                                    <span class="text-slate-400">NISN: <span class="font-mono font-bold text-[#0b2545]">{{ $siswa->nisn ?: '-' }}</span></span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex items-end justify-center gap-2 w-full">
                                            <div class="bg-white p-0.5 rounded border border-slate-200">
                                                <img
                                                    src="{{ $qrData[$siswa->id] }}"
                                                    alt="QR"
                                                    class="w-10 h-10 object-contain rounded-xs"
                                                    crossorigin="anonymous"
                                                    loading="lazy"
                                                />
                                            </div>
                                            <div class="text-[6px] leading-tight text-slate-500 pb-0.5">
                                                <div class="font-mono font-black text-[#0b2545] text-[7px]">{{ $siswa->nisn ?: '-' }}</div>
                                                <div class="font-bold uppercase tracking-tight">Scan untuk absen</div>
                                                <div>masuk &amp; pulang</div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Footer Kartu: NIPD & Status Aktif --}}
                                    <div class="relative z-10 flex items-center justify-between border-t border-slate-100 pt-0.5 text-[6.5px] text-slate-400">
                                        <span class="font-mono font-semibold">NIPD: {{ $siswa->nipd ?: '-' }}</span>
                                        <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[6px] font-bold text-emerald-700 border border-emerald-200">
                                            PESERTA DIDIK AKTIF
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- SHEET BELAKANG (BACK SIDE) --}}
                    <div x-show="showBack()" class="a4-sheet sheet-side-back">
                        <div class="grid-2x5">
                            @foreach($chunk as $siswa)
                                <div class="card-kts-id1-back">
                                    {{-- Kiri (54%): Visi & Misi & Kontak --}}
                                    <div class="w-[54%] p-2 flex flex-col justify-between relative z-10 bg-white">
                                        <div class="relative z-10 border-b border-slate-100 pb-0.5">
                                            <h5 class="text-[7.5px] font-black uppercase tracking-wider text-[#0b2545] flex items-center gap-1">
                                                <i class="fa-solid fa-compass text-blue-700 text-[7px]"></i>
                                                <span>VISI & MISI SEKOLAH</span>
                                            </h5>
                                        </div>
                                        <div class="relative z-10 mt-1 rounded border border-blue-200 bg-blue-50/70 px-1.5 py-1 space-y-0.5">
                                            <p class="text-[6px] font-black uppercase tracking-wider text-[#0b2545]">Akun Login Sistem</p>
                                            <div class="flex items-center justify-between gap-1 text-[6px]">
                                                <span class="text-slate-500">Username</span>
                                                <span class="font-mono font-bold text-[#0b2545] truncate">{{ $kredensial[$siswa->id]['username'] ?? ($siswa->nisn ?: '-') }}</span>
                                            </div>
                                            <div class="flex items-center justify-between gap-1 text-[6px]">
                                                <span class="text-slate-500">Password</span>
                                                <span class="font-mono font-bold text-rose-700 truncate">{{ $kredensial[$siswa->id]['password'] ?? '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="relative z-10 space-y-1 my-auto py-0.5 text-slate-700">
                                            <div>
                                                <p class="text-[6px] font-bold uppercase text-blue-900 leading-none">VISI:</p>
                                                <p class="text-[6px] leading-tight text-slate-600 italic line-clamp-2">
                                                    "{{ $profilSekolah->visi ?: 'Terwujudnya insan beriman, berakhlak mulia, kompeten, dan berdaya saing global.' }}"
                                                </p>
                                            </div>
                                            <div>
                                                <p class="text-[6px] font-bold uppercase text-blue-900 leading-none mt-0.5">MISI:</p>
                                                <div class="text-[5.5px] leading-tight text-slate-600 space-y-0.5 line-clamp-3">
                                                    @if(!empty($profilSekolah->misi))
                                                        {!! nl2br(e($profilSekolah->misi)) !!}
                                                    @else
                                                        <p>1. Menyelenggarakan pendidikan kejuruan bermutu & berkarakter.</p>
                                                        <p>2. Membentuk siswa berakhlakul karimah & mandiri.</p>
                                                        <p>3. Meningkatkan kemitraan strategis dengan DUDI.</p>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="relative z-10 border-t border-slate-100 pt-0.5 text-[6px] text-slate-600 space-y-0.5">
                                            <p class="font-semibold text-slate-800 truncate">{{ $profilSekolah->alamat_lengkap ?? ($profilSekolah->alamat ?? 'Jl. Raya Sukabumi No. 12, Cianjur') }}</p>
                                            <p class="text-blue-700 font-medium truncate">{{ $profilSekolah->website ?? 'smknurulislam.sch.id' }}</p>
                                        </div>
                                    </div>

                                    {{-- Kanan (46%): Blok Navy dengan Logo & Nama Sekolah --}}
                                    <div class="w-[46%] p-2.5 bg-[#0b2545] text-white flex flex-col items-center justify-center text-center relative overflow-hidden">
                                        <div class="relative z-10 mb-1">
                                            @if($profilSekolah->logo_url ?? null)
                                                <img src="{{ $profilSekolah->logo_url }}" class="h-9 w-9 object-contain drop-shadow-sm" alt="Logo" />
                                            @else
                                                <i class="fa-solid fa-graduation-cap text-sky-300 text-xl"></i>
                                            @endif
                                        </div>
                                        <div class="relative z-10 space-y-0.5">
                                            <h4 class="text-[8.5px] font-black uppercase tracking-wide text-white leading-tight">
                                                {{ $profilSekolah->nama_sekolah ?? 'SMK NURUL ISLAM CIANJUR' }}
                                            </h4>
                                            <p class="text-[6px] text-sky-300 font-bold uppercase tracking-wider">
                                                KARTU TANDA PESERTA DIDIK
                                            </p>
                                        </div>
                                        <div class="relative z-10 mt-1.5 pt-0.5 border-t border-white/20 w-full">
                                            <span class="text-[6px] font-mono text-sky-200 tracking-wider">NPSN: {{ $profilSekolah->npsn ?? '20258123' }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                @endforeach

            </div>

            {{-- ======================================================== --}}
            {{-- TATA LETAK 1: GRID 3x4 (3 KE KANAN, 4 KE BAWAH = 12 KARTU) --}}
            {{-- HANYA KARTU AJA, TANPA LABEL / TANDA NAMA DI LUAR KARTU    --}}
            {{-- ======================================================== --}}
            <div x-show="layout === 'grid3x4'" class="space-y-8">
                
                @php
                    $chunks = $siswas->chunk(12);
                @endphp

                @foreach($chunks as $pageIndex => $chunk)
                    
                    {{-- SHEET DEPAN (FRONT SIDE) --}}
                    <div x-show="showFront()" class="a4-sheet sheet-side-front">
                        <div class="grid-3x4">
                            @foreach($chunk as $siswa)
                                @php
                                    $namaKelas = $kelasById[$siswa->kelas_id] ?? $siswa->kelas?->nama_kelas ?? ($kelasLabel ?? 'X Reguler');
                                    $namaJurusan = $siswa->jurusan ?: ($siswa->kelas?->kejuruan?->nama ?? ($siswa->kelas?->jurusan?->nama ?? 'Semua Kejuruan'));
                                    $emailSiswa = $siswa->email ?: (strtolower(str_replace(' ', '', $siswa->nama_panggilan ?: 'siswa')) . '@smknurulislam.sch.id');
                                    $teleponSiswa = $siswa->telepon ?: '-';
                                @endphp

                                {{-- KARTU DEPAN TANPA TANDA / LABEL DI LUAR --}}
                                <div class="card-kts-front">
                                    {{-- Watermark Logo Sekolah --}}
                                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-[0.04] overflow-hidden">
                                        @if($profilSekolah->logo_url ?? null)
                                            <img src="{{ $profilSekolah->logo_url }}" class="w-24 h-24 object-contain" alt="" />
                                        @else
                                            <i class="fa-solid fa-graduation-cap text-[60px] text-slate-900"></i>
                                        @endif
                                    </div>

                                    {{-- Sudut Geometris Navy Khas KTS --}}
                                    <svg class="absolute top-0 right-0 w-10 h-10 pointer-events-none z-0" viewBox="0 0 100 100" fill="none">
                                        <polygon points="30,0 100,0 100,70" fill="#0b2545" />
                                        <polygon points="12,0 22,0 100,78 100,88" fill="#0b2545" />
                                    </svg>
                                    <svg class="absolute bottom-0 right-0 w-10 h-10 pointer-events-none z-0" viewBox="0 0 100 100" fill="none">
                                        <polygon points="30,100 100,100 100,30" fill="#0b2545" />
                                        <polygon points="12,100 22,100 100,22 100,12" fill="#0b2545" />
                                    </svg>

                                    {{-- Header: Logo & Nama Sekolah --}}
                                    <div class="relative z-10 flex items-center gap-1.5 border-b border-slate-100 pb-0.5 pr-5">
                                        <div class="h-5 w-5 shrink-0 flex items-center justify-center">
                                            @if($profilSekolah->logo_url ?? null)
                                                <img src="{{ $profilSekolah->logo_url }}" class="h-full w-full object-contain" alt="Logo" />
                                            @else
                                                <i class="fa-solid fa-graduation-cap text-[#0b2545] text-[10px]"></i>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <h4 class="text-[7.5px] font-black uppercase tracking-wide text-[#0b2545] leading-tight truncate">
                                                {{ $profilSekolah->nama_sekolah ?? 'SMK NURUL ISLAM CIANJUR' }}
                                            </h4>
                                            <p class="text-[5px] text-slate-400 font-bold uppercase tracking-wider">KARTU TANDA PESERTA DIDIK</p>
                                        </div>
                                    </div>

                                    {{-- Badan Kartu: QR Code (Kiri) | Garis Pembatas | Info Siswa (Kanan) --}}
                                    <div class="relative z-10 flex items-center gap-1.5 my-auto py-0">
                                        
                                        {{-- Kotak QR Code --}}
                                        <div class="shrink-0 flex flex-col items-center">
                                            <div class="bg-white p-0.5 rounded border border-slate-200 shadow-xs flex flex-col items-center">
                                                <img 
                                                    src="{{ $qrData[$siswa->id] }}" 
                                                    alt="QR"
                                                    class="w-7 h-7 object-contain rounded-xs"
                                                    crossorigin="anonymous"
                                                    loading="lazy"
                                                />
                                                <span class="text-[5px] font-mono font-black text-[#0b2545] leading-none mt-0.5">{{ $siswa->nisn ?: '-' }}</span>
                                            </div>
                                        </div>

                                        {{-- Garis Pembatas Vertikal --}}
                                        <div class="w-px h-11 bg-slate-200 shrink-0"></div>

                                        {{-- Data Rinci Siswa --}}
                                        <div class="min-w-0 flex-1 space-y-0.5 pr-1">
                                            <div>
                                                <h3 class="text-[8px] font-black text-[#0b2545] tracking-tight leading-tight truncate">
                                                    {{ $siswa->nama }}
                                                </h3>
                                                <p class="text-[6px] font-bold text-blue-700 truncate leading-tight">
                                                    {{ $namaJurusan }}
                                                </p>
                                            </div>

                                            <div class="space-y-0.5 text-[5.5px]">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-slate-400 font-medium">Kelas:</span>
                                                    <span class="font-bold text-slate-800 truncate ml-1">{{ $namaKelas }}</span>
                                                </div>
                                                <div class="flex items-center justify-between">
                                                    <span class="text-slate-400 font-medium">NISN:</span>
                                                    <span class="font-mono font-bold text-[#0b2545] truncate ml-1">{{ $siswa->nisn ?: '-' }}</span>
                                                </div>
                                                <div class="flex items-center justify-between">
                                                    <span class="text-slate-400 font-medium">Email:</span>
                                                    <span class="text-slate-700 truncate max-w-[85px] ml-1">{{ $emailSiswa }}</span>
                                                </div>
                                                <div class="flex items-center justify-between">
                                                    <span class="text-slate-400 font-medium">No. Tlpn:</span>
                                                    <span class="font-mono font-bold text-emerald-700 truncate ml-1">{{ $teleponSiswa }}</span>
                                                </div>
                                            </div>
                                        </div>

                                    </div>

                                    {{-- Footer Kartu: NIPD & Status Aktif --}}
                                    <div class="relative z-10 flex items-center justify-between border-t border-slate-100 pt-0.5 text-[5.5px] text-slate-400">
                                        <span class="font-mono font-semibold">NIPD: {{ $siswa->nipd ?: '-' }}</span>
                                        <span class="rounded bg-emerald-50 px-1 py-0.2 text-[5px] font-bold text-emerald-700 border border-emerald-200">
                                            PESERTA DIDIK AKTIF
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- SHEET BELAKANG (BACK SIDE) --}}
                    <div x-show="showBack()" class="a4-sheet sheet-side-back">
                        <div class="grid-3x4">
                            @foreach($chunk as $siswa)
                                {{-- KARTU BELAKANG TANPA TANDA / LABEL DI LUAR --}}
                                <div class="card-kts-back">
                                    {{-- Kiri (54%): Visi & Misi & Kontak --}}
                                    <div class="w-[54%] p-1.5 flex flex-col justify-between relative z-10 bg-white">
                                        <div class="relative z-10 border-b border-slate-100 pb-0.5">
                                            <h5 class="text-[6.5px] font-black uppercase tracking-wider text-[#0b2545] flex items-center gap-1">
                                                <i class="fa-solid fa-compass text-blue-700 text-[6px]"></i>
                                                <span>VISI & MISI SEKOLAH</span>
                                            </h5>
                                        </div>
                                        <div class="relative z-10 space-y-0.5 my-auto py-0.5 text-slate-700">
                                            <div>
                                                <p class="text-[5px] font-bold uppercase text-blue-900 leading-none">VISI:</p>
                                                <p class="text-[5px] leading-tight text-slate-600 italic line-clamp-2">
                                                    "{{ $profilSekolah->visi ?: 'Terwujudnya insan beriman, berakhlak mulia, kompeten, dan berdaya saing global.' }}"
                                                </p>
                                            </div>
                                            <div>
                                                <p class="text-[5px] font-bold uppercase text-blue-900 leading-none mt-0.5">MISI:</p>
                                                <div class="text-[4.5px] leading-tight text-slate-600 space-y-0.5 line-clamp-3">
                                                    @if(!empty($profilSekolah->misi))
                                                        {!! nl2br(e($profilSekolah->misi)) !!}
                                                    @else
                                                        <p>1. Menyelenggarakan pendidikan kejuruan bermutu & berkarakter.</p>
                                                        <p>2. Membentuk siswa berakhlakul karimah & mandiri.</p>
                                                        <p>3. Meningkatkan kemitraan strategis dengan DUDI.</p>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="relative z-10 border-t border-slate-100 pt-0.5 text-[5px] text-slate-600 space-y-0.5">
                                            <p class="font-semibold text-slate-800 truncate">{{ $profilSekolah->alamat_lengkap ?? ($profilSekolah->alamat ?? 'Jl. Raya Sukabumi No. 12, Cianjur') }}</p>
                                            <p class="text-blue-700 font-medium truncate">{{ $profilSekolah->website ?? 'smknurulislam.sch.id' }}</p>
                                        </div>
                                    </div>

                                    {{-- Kanan (46%): Blok Navy dengan Logo & Nama Sekolah --}}
                                    <div class="w-[46%] p-1.5 bg-[#0b2545] text-white flex flex-col items-center justify-center text-center relative overflow-hidden">
                                        <div class="relative z-10 mb-0.5">
                                            @if($profilSekolah->logo_url ?? null)
                                                <img src="{{ $profilSekolah->logo_url }}" class="h-6 w-6 object-contain drop-shadow-sm" alt="Logo" />
                                            @else
                                                <i class="fa-solid fa-graduation-cap text-sky-300 text-sm"></i>
                                            @endif
                                        </div>
                                        <div class="relative z-10 space-y-0.5">
                                            <h4 class="text-[7px] font-black uppercase tracking-wide text-white leading-tight">
                                                {{ $profilSekolah->nama_sekolah ?? 'SMK NURUL ISLAM CIANJUR' }}
                                            </h4>
                                            <p class="text-[5px] text-sky-300 font-bold uppercase tracking-wider">
                                                KARTU TANDA PESERTA DIDIK
                                            </p>
                                        </div>
                                        <div class="relative z-10 mt-1 pt-0.5 border-t border-white/20 w-full">
                                            <span class="text-[5px] font-mono text-sky-200 tracking-wider">NPSN: {{ $profilSekolah->npsn ?? '20258123' }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                @endforeach

            </div>

            {{-- ======================================================== --}}
            {{-- TATA LETAK 2: GRID 2 KOLOM (BESAR)                       --}}
            {{-- ======================================================== --}}
            <div x-show="layout === 'pair'" class="space-y-6">
                @foreach($siswas as $idx => $siswa)
                    @php
                        $namaKelas = $kelasById[$siswa->kelas_id] ?? $siswa->kelas?->nama_kelas ?? ($kelasLabel ?? 'X Reguler');
                        $namaJurusan = $siswa->jurusan ?: ($siswa->kelas?->kejuruan?->nama ?? ($siswa->kelas?->jurusan?->nama ?? 'Semua Kejuruan'));
                        $emailSiswa = $siswa->email ?: (strtolower(str_replace(' ', '', $siswa->nama_panggilan ?: 'siswa')) . '@smknurulislam.sch.id');
                        $teleponSiswa = $siswa->telepon ?: '-';
                    @endphp

                    <div class="card-item space-y-2">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start justify-center">
                            
                            {{-- SISI DEPAN --}}
                            <div x-show="showFront()" class="w-full">
                                <div class="w-full max-w-[440px] mx-auto min-h-[260px] rounded-xl bg-white text-slate-800 p-4 shadow-sm border border-slate-200 relative overflow-hidden flex flex-col justify-between">
                                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-[0.05] overflow-hidden">
                                        @if($profilSekolah->logo_url ?? null)
                                            <img src="{{ $profilSekolah->logo_url }}" class="w-64 h-64 object-contain" alt="" />
                                        @else
                                            <i class="fa-solid fa-graduation-cap text-[180px] text-slate-900"></i>
                                        @endif
                                    </div>
                                    <svg class="absolute top-0 right-0 w-24 h-24 pointer-events-none z-0" viewBox="0 0 100 100" fill="none">
                                        <polygon points="30,0 100,0 100,70" fill="#0b2545" />
                                        <polygon points="12,0 22,0 100,78 100,88" fill="#0b2545" />
                                    </svg>
                                    <svg class="absolute bottom-0 right-0 w-24 h-24 pointer-events-none z-0" viewBox="0 0 100 100" fill="none">
                                        <polygon points="30,100 100,100 100,30" fill="#0b2545" />
                                        <polygon points="12,100 22,100 100,22 100,12" fill="#0b2545" />
                                    </svg>

                                    <div class="relative z-10 flex items-center justify-between border-b border-slate-100 pb-2">
                                        <div class="flex items-center gap-2.5 min-w-0 pr-12">
                                            <div class="h-10 w-10 shrink-0 flex items-center justify-center">
                                                @if($profilSekolah->logo_url ?? null)
                                                    <img src="{{ $profilSekolah->logo_url }}" class="h-full w-full object-contain" alt="Logo" />
                                                @else
                                                    <i class="fa-solid fa-graduation-cap text-[#0b2545] text-xl"></i>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <h4 class="text-[11.5px] font-black uppercase tracking-wider text-[#0b2545] leading-tight truncate">
                                                    {{ $profilSekolah->nama_sekolah ?? 'SMK NURUL ISLAM CIANJUR' }}
                                                </h4>
                                                <p class="text-[7.5px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">KARTU TANDA PESERTA DIDIK</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="relative z-10 flex items-center gap-3.5 my-auto py-1.5">
                                        <div class="shrink-0 flex flex-col items-center justify-center">
                                            <div class="bg-white p-2 rounded-lg border border-slate-200 shadow-xs flex flex-col items-center">
                                                <img 
                                                    src="{{ $qrData[$siswa->id] }}" 
                                                    alt="QR"
                                                    class="w-[72px] h-[72px] object-contain rounded-xs"
                                                    crossorigin="anonymous"
                                                    loading="lazy"
                                                />
                                                <span class="text-[7px] font-mono font-bold text-slate-400 uppercase tracking-widest mt-1">SCAN PROFIL</span>
                                                <span class="text-[8.5px] font-mono font-extrabold text-[#0b2545]">{{ $siswa->nisn ?: '-' }}</span>
                                            </div>
                                        </div>
                                        <div class="w-px h-32 bg-slate-200 shrink-0"></div>
                                        <div class="min-w-0 flex-1 space-y-1 pr-6">
                                            <div>
                                                <h3 class="text-sm font-extrabold text-[#0b2545] tracking-tight leading-tight truncate">
                                                    {{ $siswa->nama }}
                                                </h3>
                                                <p class="text-[9px] font-semibold text-blue-700 truncate mt-0.5">
                                                    {{ $namaJurusan }}
                                                </p>
                                            </div>
                                            <div class="space-y-1 pt-0.5 text-[8.5px]">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-slate-400 font-medium">Kelas:</span>
                                                    <span class="font-bold text-slate-800 truncate ml-1">{{ $namaKelas }}</span>
                                                </div>
                                                <div class="flex items-center justify-between">
                                                    <span class="text-slate-400 font-medium">NISN:</span>
                                                    <span class="font-mono font-bold text-[#0b2545] truncate ml-1">{{ $siswa->nisn ?: '-' }}</span>
                                                </div>
                                                <div class="flex items-center justify-between">
                                                    <span class="text-slate-400 font-medium">Email:</span>
                                                    <span class="font-medium text-slate-800 truncate max-w-[125px] ml-1">{{ $emailSiswa }}</span>
                                                </div>
                                                <div class="flex items-center justify-between">
                                                    <span class="text-slate-400 font-medium">No. Tlpn:</span>
                                                    <span class="font-mono font-bold text-emerald-600 truncate ml-1">{{ $teleponSiswa }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="relative z-10 flex items-center justify-between border-t border-slate-100 pt-1 text-[7.5px] text-slate-400">
                                        <span class="font-mono font-semibold">NIPD: {{ $siswa->nipd ?: '-' }}</span>
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[7.5px] font-bold text-emerald-700 border border-emerald-200">
                                            PESERTA DIDIK AKTIF
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- SISI BELAKANG --}}
                            <div x-show="showBack()" class="w-full">
                                <div class="w-full max-w-[440px] mx-auto min-h-[260px] rounded-xl bg-white text-slate-800 shadow-sm border border-slate-200 relative overflow-hidden flex flex-row">
                                    <div class="w-[54%] p-3.5 flex flex-col justify-between relative z-10 bg-white">
                                        <div class="relative z-10 border-b border-slate-100 pb-1.5">
                                            <h5 class="text-[9px] font-black uppercase tracking-wider text-[#0b2545] flex items-center gap-1">
                                                <i class="fa-solid fa-compass text-blue-700"></i>
                                                <span>VISI & MISI SEKOLAH</span>
                                            </h5>
                                        </div>
                                        <div class="relative z-10 space-y-1.5 my-auto py-1 text-slate-700">
                                            <div>
                                                <p class="text-[7.5px] font-bold uppercase tracking-wider text-blue-900">VISI:</p>
                                                <p class="text-[7.5px] leading-snug text-slate-600 italic">
                                                    "{{ $profilSekolah->visi ?: 'Terwujudnya insan beriman, kompeten, mandiri, dan berdaya saing global.' }}"
                                                </p>
                                            </div>
                                            <div>
                                                <p class="text-[7.5px] font-bold uppercase tracking-wider text-blue-900">MISI:</p>
                                                <div class="text-[7px] leading-tight text-slate-600 space-y-0.5 max-h-[72px] overflow-hidden">
                                                    @if(!empty($profilSekolah->misi))
                                                        {!! nl2br(e($profilSekolah->misi)) !!}
                                                    @else
                                                        <p>1. Menyelenggarakan pendidikan kejuruan bermutu & berkarakter.</p>
                                                        <p>2. Membentuk siswa berakhlakul karimah & berjiwa wirausaha.</p>
                                                        <p>3. Meningkatkan kemitraan strategis dengan DUDI.</p>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="relative z-10 border-t border-slate-100 pt-1.5 text-[7.5px] text-slate-600 space-y-0.5">
                                            <p class="font-semibold text-slate-800 truncate">{{ $profilSekolah->alamat_lengkap ?? ($profilSekolah->alamat ?? 'Jl. Raya Sukabumi No. 12, Cianjur') }}</p>
                                            <p class="text-blue-700 font-medium truncate">{{ $profilSekolah->website ?? 'smknurulislam.sch.id' }}</p>
                                        </div>
                                    </div>

                                    <div class="w-[46%] p-4 bg-[#0b2545] text-white flex flex-col items-center justify-center text-center relative overflow-hidden">
                                        <div class="relative z-10 mb-2">
                                            @if($profilSekolah->logo_url ?? null)
                                                <img src="{{ $profilSekolah->logo_url }}" class="h-20 w-20 object-contain drop-shadow-md" alt="Logo" />
                                            @else
                                                <i class="fa-solid fa-graduation-cap text-sky-300 text-4xl"></i>
                                            @endif
                                        </div>
                                        <div class="relative z-10 space-y-0.5">
                                            <h4 class="text-[11.5px] font-black uppercase tracking-wider text-white leading-tight">
                                                {{ $profilSekolah->nama_sekolah ?? 'SMK NURUL ISLAM CIANJUR' }}
                                            </h4>
                                            <p class="text-[7.5px] text-sky-300 font-bold uppercase tracking-widest">
                                                KARTU TANDA PESERTA DIDIK
                                            </p>
                                        </div>
                                        <div class="relative z-10 mt-2.5 pt-1.5 border-t border-white/15 w-full">
                                            <span class="text-[7.5px] font-mono text-sky-200 tracking-wider">NPSN: {{ $profilSekolah->npsn ?? '20258123' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                @endforeach
            </div>

        @endif

        {{-- INSTRUCTION NOTE (NO PRINT) --}}
        <div class="no-print rounded-xl bg-blue-50 border border-blue-200 p-4 text-xs text-blue-900 flex items-start gap-3 shadow-xs mt-8">
            <i class="fa-solid fa-circle-info text-[#0b2545] text-base mt-0.5 shrink-0"></i>
            <div>
                <p class="font-bold text-blue-950">Petunjuk Cetak & Unduh Masal Kartu Tanda Siswa (KTS):</p>
                <ul class="list-disc list-inside text-[11px] text-blue-800 mt-1 space-y-0.5">
                    <li>Kartu ditata dalam susunan <b>3 kolom ke samping (kanan)</b> dan <b>4 baris ke bawah</b> sehingga memuat <b>12 kartu per lembar kertas A4</b>.</li>
                    <li>Hasil cetak dan berkas PDF hanya memuat kartu murni tanpa garis/tanda nama di luar kartu sehingga siap langsung dipotong (cutting).</li>
                    <li>Pada dialog cetak browser (Ctrl + P), pastikan mencentang opsi <b>"Grafik latar belakang" (Background graphics)</b> agar ornamen warna tercetak sempurna.</li>
                </ul>
            </div>
        </div>

    </main>

    {{-- SCRIPT GENERASI PDF MASAL --}}
    <script>
        const outputMode = @js($output);

        async function downloadMassPDF() {
            const element = document.getElementById('print-document');
            const btn = document.getElementById('btn-download-pdf');
            const originalContent = btn.innerHTML;
            const state = document.body._x_dataStack?.[0] ?? {};
            const currentFormat = state.format ?? 'front';
            const currentLayout = state.layout ?? 'grid2x5';
            const tampilDepan = currentFormat === 'both' || currentFormat === 'front';
            const tampilBelakang = currentFormat === 'both' || currentFormat === 'back';
            const layoutTag = currentLayout === 'grid2x5' ? 'Standar_KTS_85x54_' : (currentLayout === 'grid3x4' ? '3x4_12_Lembar_' : '2_Kolom_');
            const baseName = 'Kartu_Siswa_Kelas_{{ Str::slug($kelasLabel ?? "Semua", "_") }}_' + layoutTag + '{{ date("Ymd_His") }}';

            const sheets = [...document.querySelectorAll('.sheet-side-front, .sheet-side-back')];
            const displayAwal = new Map(sheets.map((el) => [el, el.style.display]));

            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-xs"></i><span>Membuat PDF Masal...</span>';
            btn.disabled = true;

            const makePdf = (filename) => html2pdf().set({
                margin: [4, 4, 4, 4],
                filename: filename,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, logging: false },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['css', 'legacy'] }
            }).from(element).save();

            const aturTampil = (selector, tampil) => {
                document.querySelectorAll(selector).forEach((el) => {
                    el.style.display = tampil ? '' : 'none';
                });
            };

            try {
                if (outputMode === 'pisah') {
                    if (tampilDepan) {
                        aturTampil('.sheet-side-front', true);
                        aturTampil('.sheet-side-back', false);
                        await makePdf(baseName + '_depan.pdf');
                    }
                    if (tampilBelakang) {
                        await new Promise((resolve) => setTimeout(resolve, 600));
                        aturTampil('.sheet-side-front', false);
                        aturTampil('.sheet-side-back', true);
                        await makePdf(baseName + '_belakang.pdf');
                    }
                } else {
                    aturTampil('.sheet-side-front', tampilDepan);
                    aturTampil('.sheet-side-back', tampilBelakang);
                    await makePdf(baseName + (currentFormat === 'both' ? '.pdf' : '_' + currentFormat + '.pdf'));
                }

                btn.innerHTML = '<i class="fa-solid fa-check text-xs"></i><span>Berhasil Diunduh!</span>';
            } catch (err) {
                console.error('PDF Generation Error:', err);
                const pesan = 'Gagal membuat PDF otomatis. Mengalihkan ke dialog cetak browser...';
                if (typeof window.showToast === 'function') {
                    window.showToast('warning', pesan);
                }
                setTimeout(() => window.print(), 300);
            } finally {
                sheets.forEach((el) => {
                    el.style.display = displayAwal.get(el);
                });
                setTimeout(() => {
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                }, 2500);
            }
        }
    </script>
</body>
</html>
