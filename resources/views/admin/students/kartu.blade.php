<x-app-layout>
    <x-slot name="breadcrumb">Data Siswa / Kartu {{ $student->nama }}</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kartu Tanda Siswa</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $student->nama }} · NISN {{ $student->nisn ?? '-' }}</p>
            </div>
            <div class="flex gap-2 print:hidden">
                <button type="button" onclick="window.print()" class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                    Cetak Kartu
                </button>
                <a href="{{ route('admin.cetak-kartu-masal.preview', ['siswa_ids' => [$student->id], 'format' => 'both', 'layout' => 'grid2x5']) }}" class="inline-flex h-11 items-center gap-2 rounded-lg bg-blue-800 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Buka di Cetak Masal</a>
            </div>
        </div>
    </x-slot>

    <style>
        @page { size: A4 portrait; margin: 10mm; }
        .kartu-preview { width: 85.6mm; height: 54mm; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; padding: 4mm 5mm; box-shadow: 0 6px 20px rgba(15, 23, 42, .08); page-break-inside: avoid; }
        .kartu-preview.back { flex-direction: row; }
        .kartu-sudut { position: absolute; right: -6mm; top: -6mm; width: 22mm; height: 22mm; background: #0b2545; transform: rotate(45deg); }
        .kartu-sudut-bawah { position: absolute; right: -8mm; bottom: -8mm; width: 20mm; height: 20mm; background: #0b2545; transform: rotate(45deg); }
        .kartu-kop { border-bottom: 1px solid #cbd5e1; padding-bottom: 1.5mm; position: relative; z-index: 1; }
        .kartu-kop .nama { font-size: 8pt; font-weight: 800; text-transform: uppercase; color: #0b2545; }
        .kartu-kop .sub { font-size: 5pt; color: #64748b; }
        .kartu-baris { display: flex; align-items: center; gap: 3mm; position: relative; z-index: 1; }
        .kartu-foto { width: 16mm; height: 20mm; border: 1px solid #cbd5e1; background: #f8fafc; display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0; font-size: 16pt; font-weight: 700; color: #94a3b8; }
        .kartu-foto img { width: 100%; height: 100%; object-fit: cover; }
        .kartu-info { min-width: 0; flex: 1; font-size: 6pt; line-height: 1.5; }
        .kartu-info strong { font-size: 8pt; color: #0b2545; text-transform: uppercase; }
        .kartu-qr { width: 17mm; height: 17mm; border: 1px solid #cbd5e1; padding: .8mm; flex-shrink: 0; }
        .kartu-qr svg { width: 100%; height: 100%; display: block; }
        .kartu-footer { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #e2e8f0; padding-top: 1mm; font-size: 4.5pt; color: #64748b; position: relative; z-index: 1; }
        .kartu-badge { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; border-radius: 2px; padding: .5mm 1.5mm; font-weight: 700; }
        .kartu-back-kiri { width: 54%; padding-right: 3mm; position: relative; z-index: 1; }
        .kartu-back-kanan { width: 46%; background: #0b2545; color: #fff; margin: -4mm -5mm -4mm 0; padding: 4mm; display: flex; flex-direction: column; justify-content: space-between; }
        .kartu-label { font-size: 4.5pt; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .3mm; }
        .kartu-nilai { font-size: 6.5pt; font-weight: 700; color: #0b2545; margin-top: .5mm; }
        .kredensial { background: rgba(255,255,255,.12); border-radius: 3px; padding: 1.5mm 2mm; margin-top: 1.5mm; }
        .kredensial .kartu-label { color: #bfdbfe; }
        .kredensial .kartu-nilai { color: #fff; font-family: monospace; }
        @media print {
            #tu-sidebar, header, .no-print { display: none !important; }
            main { padding: 0 !important; }
            .kartu-preview { box-shadow: none !important; margin-bottom: 4mm; }
        }
    </style>

    <div class="no-print mb-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        Pratinjau kartu depan (portrait) dan belakang (landscape). Klik <strong>Cetak Kartu</strong> untuk mencetak.
    </div>

    <div class="flex flex-wrap gap-6">
        <div>
            <p class="no-print mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Depan</p>
            <section class="kartu-preview">
                <div class="kartu-sudut"></div>
                <div class="kartu-kop">
                    <div class="nama">{{ config('school.name') }}</div>
                    <div class="sub">KARTU TANDA PESERTA DIDIK · NPSN {{ config('school.npsn') }}</div>
                </div>
                <div class="kartu-baris">
                    <div class="kartu-foto">
                        @if ($card['foto'])
                            <img src="{{ asset('storage/'.ltrim($card['foto'], '/')) }}" alt="Foto">
                        @else
                            {{ strtoupper(substr($card['nama'], 0, 1)) }}
                        @endif
                    </div>
                    <div class="kartu-info">
                        <strong>{{ $card['nama'] }}</strong><br>
                        NISN: {{ $card['nisn'] ?: '-' }}<br>
                        Kelas: {{ $card['kelas'] }}
                    </div>
                    <div class="kartu-qr">{!! $card['qr'] !!}</div>
                </div>
                <div class="kartu-footer">
                    <span>NIPD: {{ $student->nipd ?: '-' }}</span>
                    <span class="kartu-badge">PESERTA DIDIK AKTIF</span>
                </div>
            </section>
        </div>

        <div>
            <p class="no-print mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Belakang</p>
            <section class="kartu-preview back">
                <div class="kartu-back-kiri">
                    <div class="kartu-label">Kartu Pelajar</div>
                    <div class="kartu-nilai">{{ $card['nama'] }}</div>
                    <div class="kartu-label" style="margin-top:2mm;">Tempat, Tanggal Lahir</div>
                    <div class="kartu-nilai">{{ trim(($student->tempat_lahir ?? '').', '.($student->tanggal_lahir?->translatedFormat('d F Y') ?? ''), ', ') ?: '-' }}</div>
                    <div class="kartu-label" style="margin-top:2mm;">NISN</div>
                    <div class="kartu-nilai">{{ $card['nisn'] ?: '-' }}</div>
                    <div class="kartu-label" style="margin-top:2mm;">Alamat</div>
                    <div class="kartu-nilai" style="font-size:5.5pt;">{{ $student->alamat ?: '-' }}</div>
                </div>
                <div class="kartu-back-kanan">
                    <div>
                        <div class="kartu-label" style="color:#93c5fd;">Akun Login Sistem Web</div>
                        <div class="kredensial">
                            <div class="kartu-label">Username</div>
                            <div class="kartu-nilai">{{ $card['username'] }}</div>
                        </div>
                        <div class="kredensial">
                            <div class="kartu-label">Password</div>
                            <div class="kartu-nilai">{{ $card['password'] }}</div>
                        </div>
                    </div>
                    <div class="kartu-sudut-bawah"></div>
                    <div style="font-size:4.5pt; color:#bfdbfe;">Simpan kartu ini. Username &amp; password bersifat rahasia.</div>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
