<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Tanda Guru - {{ $guru->nama_lengkap }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        * {
            font-family: 'Plus Jakarta Sans', sans-serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; margin: 0 !important; }
            .print-page { box-shadow: none !important; margin: 0 !important; padding: 0 !important; }
            .card-container { page-break-inside: avoid !important; break-inside: avoid !important; }
        }
        @page { size: A4 portrait; margin: 1cm; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen p-4 sm:p-8 text-slate-800">

    @php
        $kodeAbsen = 'G:'.($guru->nuptk ?: ($guru->nip_yayasan ?: $guru->id));
    @endphp

    {{-- TOP ACTION BAR (NO PRINT) --}}
    <div class="no-print max-w-4xl mx-auto mb-6 flex flex-wrap items-center justify-between gap-3 bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
        <div class="flex items-center gap-3">
            <div class="h-10 w-10 rounded-xl bg-blue-50 text-[#0b2545] flex items-center justify-center font-bold text-lg">
                <i class="fa-solid fa-id-badge"></i>
            </div>
            <div>
                <h2 class="text-sm font-bold text-slate-900">Kartu Tanda Guru (KTG) Digital</h2>
                <p class="text-xs text-slate-500">{{ $guru->nama_lengkap }}{{ $guru->gelar ? ', '.$guru->gelar : '' }} &bull; NUPTK: <span class="font-mono font-bold text-[#0b2545]">{{ $guru->nuptk ?: '-' }}</span> &bull; NIP Yayasan: <span class="font-mono font-bold text-blue-700">{{ $guru->nip_yayasan ?: '-' }}</span></p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button
                id="btn-download-pdf"
                onclick="downloadPDF()"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-700 hover:bg-blue-800 px-4 py-2.5 text-xs font-bold text-white shadow-md hover:shadow-lg active:scale-95 transition-all"
            >
                <i class="fa-solid fa-file-pdf"></i>
                <span>Download PDF</span>
            </button>

            <button
                onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-sm active:scale-95 transition-all"
            >
                <i class="fa-solid fa-print text-slate-500"></i>
                <span>Cetak Dokumen</span>
            </button>

            <button
                onclick="window.close()"
                class="rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 px-3.5 py-2.5 text-xs font-semibold text-slate-600 transition"
            >
                Tutup
            </button>
        </div>
    </div>

    {{-- PRINT CONTAINER (DEPAN & BELAKANG) --}}
    <div class="print-page max-w-4xl mx-auto space-y-6">

        <div id="print-document" class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start justify-center">

            {{-- ============================== --}}
            {{-- 1. SISI DEPAN (FRONT SIDE)     --}}
            {{-- ============================== --}}
            <div class="card-container space-y-2">
                <p class="no-print text-[11px] font-bold uppercase tracking-wider text-slate-500 text-center flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-credit-card text-[#0b2545]"></i>
                    <span>Tampak Depan (Identitas Guru)</span>
                </p>

                <div class="w-full max-w-[440px] mx-auto min-h-[260px] rounded-2xl bg-white text-slate-800 p-4 shadow-xl border border-slate-200/90 relative overflow-hidden flex flex-col justify-between">
                    {{-- SILUET WATERMARK LOGO SEKOLAH (FRONT CARD) --}}
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-[0.05] overflow-hidden">
                        @if($profilSekolah->logo_url ?? null)
                            <img src="{{ $profilSekolah->logo_url }}" class="w-64 h-64 object-contain" alt="Watermark" />
                        @else
                            <i class="fa-solid fa-id-card text-[180px] text-slate-900"></i>
                        @endif
                    </div>

                    {{-- Top-Right Geometric Cut Shapes (Photo Style) --}}
                    <svg class="absolute top-0 right-0 w-24 h-24 pointer-events-none z-0" viewBox="0 0 100 100" fill="none">
                        <polygon points="30,0 100,0 100,70" fill="#0b2545" />
                        <polygon points="12,0 22,0 100,78 100,88" fill="#0b2545" />
                    </svg>

                    {{-- Bottom-Right Geometric Cut Shapes (Photo Style) --}}
                    <svg class="absolute bottom-0 right-0 w-24 h-24 pointer-events-none z-0" viewBox="0 0 100 100" fill="none">
                        <polygon points="30,100 100,100 100,30" fill="#0b2545" />
                        <polygon points="12,100 22,100 100,22 100,12" fill="#0b2545" />
                    </svg>

                    {{-- Header Logo & Nama Sekolah dari Profil Sekolah --}}
                    <div class="relative z-10 flex items-center justify-between border-b border-slate-100 pb-2">
                        <div class="flex items-center gap-2.5 min-w-0 pr-12">
                            <div class="h-10 w-10 shrink-0 flex items-center justify-center">
                                @if($profilSekolah->logo_url ?? null)
                                    <img src="{{ $profilSekolah->logo_url }}" class="h-full w-full object-contain drop-shadow-sm" alt="Logo" />
                                @else
                                    <i class="fa-solid fa-graduation-cap text-[#0b2545] text-xl"></i>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-[11.5px] font-black uppercase tracking-wider text-[#0b2545] leading-tight truncate">
                                    {{ $profilSekolah->nama_sekolah ?? 'SMK NURUL ISLAM CIANJUR' }}
                                </h4>
                                <p class="text-[7.5px] text-slate-400 font-bold uppercase tracking-widest mt-0.5">KARTU TANDA GURU</p>
                            </div>
                        </div>
                    </div>

                    {{-- Main Body: Left QR / Vertical Divider / Right Guru Info --}}
                    <div class="relative z-10 flex items-center gap-3.5 my-auto py-1.5">

                        {{-- QR Code Absensi --}}
                        <div class="shrink-0 flex flex-col items-center justify-center">
                            <div class="bg-white p-2 rounded-xl border border-slate-200 shadow-sm flex flex-col items-center">
                                <div id="qrcode" class="w-[72px] h-[72px] flex items-center justify-center"></div>
                                <span class="text-[7px] font-mono font-bold text-slate-400 uppercase tracking-widest mt-1">SCAN ABSENSI</span>
                                <span class="text-[8.5px] font-mono font-extrabold text-[#0b2545]">{{ $guru->nuptk ?: ($guru->nip_yayasan ?: '-') }}</span>
                            </div>
                        </div>

                        {{-- Vertical Divider Line --}}
                        <div class="w-px h-32 bg-slate-200 shrink-0"></div>

                        {{-- Right Side: Nama, Jabatan, NUPTK, Unit Kerja, Status --}}
                        <div class="min-w-0 flex-1 space-y-1 pr-6">
                            <div>
                                <h3 class="text-sm font-extrabold text-[#0b2545] tracking-tight leading-tight">
                                    {{ $guru->nama_lengkap }}
                                </h3>
                                @if($guru->gelar)
                                    <p class="text-[9px] font-semibold text-blue-700 leading-tight truncate mt-0.5">{{ $guru->gelar }}</p>
                                @endif
                                <p class="text-[8px] font-bold uppercase tracking-wide text-slate-500 truncate mt-0.5">{{ $guru->jabatan }}</p>
                            </div>

                            <div class="space-y-1 pt-0.5 text-[8.5px]">
                                {{-- NUPTK --}}
                                <div class="flex items-center gap-1.5">
                                    <div class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700 text-[8px]">
                                        <i class="fa-solid fa-hashtag"></i>
                                    </div>
                                    <div class="min-w-0 flex-1 flex items-center justify-between">
                                        <span class="text-slate-400 font-medium">NUPTK:</span>
                                        <span class="font-mono font-bold text-[#0b2545] truncate ml-1">{{ $guru->nuptk ?: '-' }}</span>
                                    </div>
                                </div>

                                {{-- NIP --}}
                                <div class="flex items-center gap-1.5">
                                    <div class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700 text-[8px]">
                                        <i class="fa-solid fa-id-badge"></i>
                                    </div>
                                    <div class="min-w-0 flex-1 flex items-center justify-between">
                                        <span class="text-slate-400 font-medium">NIP:</span>
                                        <span class="font-mono font-bold text-[#0b2545] truncate ml-1">{{ $guru->nip ?: '-' }}</span>
                                    </div>
                                </div>

                                {{-- NIP Yayasan --}}
                                <div class="flex items-center gap-1.5">
                                    <div class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700 text-[8px]">
                                        <i class="fa-solid fa-building"></i>
                                    </div>
                                    <div class="min-w-0 flex-1 flex items-center justify-between">
                                        <span class="text-slate-400 font-medium">NIP YYS:</span>
                                        <span class="font-mono font-bold text-slate-800 truncate ml-1">{{ $guru->nip_yayasan ?: '-' }}</span>
                                    </div>
                                </div>

                                {{-- Unit Kerja --}}
                                <div class="flex items-center gap-1.5">
                                    <div class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-700 text-[8px]">
                                        <i class="fa-solid fa-briefcase"></i>
                                    </div>
                                    <div class="min-w-0 flex-1 flex items-center justify-between">
                                        <span class="text-slate-400 font-medium">Unit:</span>
                                        <span class="font-medium text-slate-800 truncate ml-1 max-w-[140px]">{{ $guru->unit_kerja ?: '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- Footer Bar --}}
                    <div class="relative z-10 flex items-center justify-between border-t border-slate-100 pt-1 text-[7.5px] text-slate-400">
                        <span class="font-semibold">Status: {{ $guru->status_kepegawaian }}</span>
                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[7.5px] font-bold text-emerald-700 border border-emerald-200">
                            GURU AKTIF
                        </span>
                    </div>
                </div>
            </div>

            {{-- =============================================== --}}
            {{-- 2. SISI BELAKANG (BACK - SPLIT PHOTO DESIGN)   --}}
            {{-- =============================================== --}}
            <div class="card-container space-y-2">
                <p class="no-print text-[11px] font-bold uppercase tracking-wider text-slate-500 text-center flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-layer-group text-[#0b2545]"></i>
                    <span>Tampak Belakang (Siluet Logo & Visi Misi)</span>
                </p>

                <div class="w-full max-w-[440px] mx-auto min-h-[260px] rounded-2xl bg-white text-slate-800 shadow-xl border border-slate-200/90 relative overflow-hidden flex flex-row">
                    {{-- LEFT HALF (54%): VISI & MISI SEKOLAH & CONTACT --}}
                    <div class="w-[54%] p-3.5 flex flex-col justify-between relative z-10 bg-white">
                        {{-- SILUET WATERMARK LOGO SEKOLAH (BACK LEFT) --}}
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-[0.04] overflow-hidden">
                            @if($profilSekolah->logo_url ?? null)
                                <img src="{{ $profilSekolah->logo_url }}" class="w-48 h-48 object-contain" alt="Watermark" />
                            @endif
                        </div>

                        {{-- Top Header Left --}}
                        <div class="relative z-10 border-b border-slate-100 pb-1.5">
                            <h5 class="text-[9px] font-black uppercase tracking-wider text-[#0b2545] flex items-center gap-1">
                                <i class="fa-solid fa-compass text-blue-700"></i>
                                <span>VISI & MISI SEKOLAH</span>
                            </h5>
                        </div>

                        {{-- Visi & Misi Content --}}
                        <div class="relative z-10 space-y-1.5 my-auto py-1 text-slate-700">
                            {{-- Visi --}}
                            <div>
                                <p class="text-[7.5px] font-bold uppercase tracking-wider text-blue-900">VISI:</p>
                                <p class="text-[7.5px] leading-snug text-slate-600 italic">
                                    "{{ $profilSekolah->visi ?: 'Terwujudnya insan yang beriman, berakhlak mulia, kompeten dalam keahlian, mandiri, dan berdaya saing global.' }}"
                                </p>
                            </div>

                            {{-- Misi --}}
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

                        {{-- School Contact Footer --}}
                        <div class="relative z-10 border-t border-slate-100 pt-1.5 text-[7.5px] text-slate-600 space-y-0.5">
                            <p class="font-semibold text-slate-800 truncate flex items-center gap-1">
                                <i class="fa-solid fa-location-dot text-blue-700 text-[7.5px]"></i>
                                <span>{{ $profilSekolah->alamat_lengkap ?? $profilSekolah->alamat ?? 'Jl. Raya Sukabumi No. 12, Cianjur' }}</span>
                            </p>
                            <p class="text-blue-700 font-medium truncate flex items-center gap-1">
                                <i class="fa-solid fa-globe text-blue-500 text-[7px]"></i>
                                <span>{{ $profilSekolah->website ?? 'smknurulislam.sch.id' }}</span>
                            </p>
                        </div>
                    </div>

                    {{-- RIGHT HALF (46%): DEEP NAVY BLOCK --}}
                    <div class="w-[46%] p-4 bg-[#0b2545] text-white flex flex-col items-center justify-center text-center relative overflow-hidden">

                        {{-- SILUET LOGO WATERMARK --}}
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-[0.10] overflow-hidden">
                            @if($profilSekolah->logo_url ?? null)
                                <img src="{{ $profilSekolah->logo_url }}" class="w-56 h-56 object-contain brightness-0 invert" alt="Silhouette" />
                            @else
                                <i class="fa-solid fa-id-card text-[140px] text-white"></i>
                            @endif
                        </div>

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
                                KARTU TANDA GURU
                            </p>
                        </div>

                        <div class="relative z-10 mt-2.5 pt-1.5 border-t border-white/15 w-full">
                            <span class="text-[7.5px] font-mono text-sky-200 tracking-wider">NPSN: {{ $profilSekolah->npsn ?? '20258123' }}</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- INSTRUCTION NOTE (NO PRINT) --}}
        <div class="no-print rounded-2xl bg-blue-50 border border-blue-200 p-4 text-xs text-blue-900 flex items-start gap-3 shadow-sm">
            <i class="fa-solid fa-circle-info text-[#0b2545] text-base mt-0.5 shrink-0"></i>
            <div>
                <p class="font-bold text-blue-950">Petunjuk Pencetakan Kartu Tanda Guru (KTG):</p>
                <ul class="list-disc list-inside text-[11px] text-blue-800 mt-1 space-y-0.5">
                    <li>Gunakan kertas PVC Card (ID card standard) atau kertas foto tebal (230-260 gsm).</li>
                    <li>Pada dialog cetak browser, pastikan centang opsi <b>"Grafik latar belakang" (Background graphics)</b> agar aksen sudut & warna blok navy tercetak sempurna.</li>
                    <li>Pilih skala pencetakan <b>100% (Default)</b> dengan orientasi <b>Potret (Portrait)</b>.</li>
                    <li>QR berisi <b>{{ $kodeAbsen }}</b>. Kartu dipakai scan absensi guru; jangan dimodifikasi.</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        // Inisialisasi QR Code saat halaman selesai dimuat
        document.addEventListener('DOMContentLoaded', function () {
            var container = document.getElementById('qrcode');
            if (container && typeof QRCode !== 'undefined') {
                new QRCode(container, {
                    text: @json($kodeAbsen),
                    width: 68,
                    height: 68,
                    colorDark: '#0b2545',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        });

        function downloadPDF() {
            var element = document.getElementById('print-document');
            var btn = document.getElementById('btn-download-pdf');
            var originalContent = btn.innerHTML;

            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-xs"></i><span>Membuat PDF...</span>';
            btn.disabled = true;

            var opt = {
                margin: [6, 6, 6, 6],
                filename: 'Kartu_Guru_{{ Str::slug($guru->nama_lengkap, '_') }}_{{ $guru->nuptk ?: ($guru->nip_yayasan ?: $guru->id) }}.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, logging: false },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(element).save().then(function () {
                btn.innerHTML = '<i class="fa-solid fa-check text-xs"></i><span>Berhasil Diunduh!</span>';
                setTimeout(function () {
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                }, 2000);
            }).catch(function () {
                btn.innerHTML = originalContent;
                btn.disabled = false;
                window.print();
            });
        }
    </script>
</body>
</html>
