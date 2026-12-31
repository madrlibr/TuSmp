<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Absen Tendik — {{ $ruangan->nama_ruangan }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @page { size: A5 portrait; margin: 10mm; }
        @media print {
            body { background: #fff !important; padding: 0 !important; margin: 0 !important; }
            .no-print { display: none !important; }
            .qr-print-wrapper { box-shadow: none !important; border: none !important; padding: 0 !important; background: #fff !important; }
            .qr-ruangan-card { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; width: 100% !important; page-break-inside: avoid; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 p-4 text-slate-800 sm:p-6">
    <div class="mx-auto max-w-lg space-y-4">
        <div class="no-print flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-3.5 shadow-xs ring-1 ring-slate-200/80">
            <div>
                <h1 class="text-sm font-semibold text-slate-900">QR Absen Tendik — {{ $ruangan->nama_ruangan }}</h1>
                <p class="mt-0.5 text-xs text-slate-500">Cetak kartu ini lalu tempelkan di {{ $ruangan->nama_ruangan }}.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.ruangan.qr.pdf', $ruangan) }}" class="inline-flex h-9 items-center gap-2 rounded-lg bg-blue-800 px-3.5 text-xs font-medium text-white transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
                    Cetak QR (PDF)
                </a>
                <form method="POST" action="{{ route('admin.ruangan.qr.reset', $ruangan) }}" id="reset-qr-ruangan-form">
                    @csrf
                    <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                        Reset QR
                    </button>
                </form>
                <a href="{{ route('admin.ruangan.index') }}" class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-medium text-slate-700 transition-colors duration-150 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">
                    Kembali
                </a>
            </div>
        </div>

        <div class="qr-print-wrapper rounded-xl bg-white p-6 shadow-xs ring-1 ring-slate-200/80">
            <div class="qr-ruangan-card mx-auto max-w-[110mm] rounded-xl border border-slate-300 bg-white p-8 text-center">
                <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center">
                    @if ($profilSekolah?->logo_url)
                        <img src="{{ $profilSekolah->logo_url }}" alt="Logo Sekolah" class="h-full w-full object-contain" />
                    @else
                        <svg class="size-10 text-blue-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg>
                    @endif
                </div>

                <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">{{ strtoupper((string) config('school.name')) }}</p>
                <h2 class="mt-1 text-2xl font-bold uppercase tracking-tight text-slate-900">{{ $ruangan->nama_ruangan }}</h2>
                <p class="mt-1 text-xs font-semibold text-blue-800">KODE QR ABSEN TENDIK · {{ $ruangan->kode_ruangan }}</p>

                <div class="mx-auto my-5 w-56 rounded-xl border border-slate-200 bg-white p-3">
                    <img src="{{ $qrDataUri }}" alt="QR ruangan {{ $ruangan->nama_ruangan }}" class="block h-full w-full" />
                </div>

                <p class="font-mono text-sm font-bold tracking-wider text-slate-900">{{ $payload }}</p>
                <p class="mt-3 text-xs leading-relaxed text-slate-600">
                    Pindai QR ini sekali dalam sehari saat bertugas di {{ $ruangan->nama_ruangan }}, dalam radius sekolah.
                </p>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('reset-qr-ruangan-form');
            if (!form) return;

            form.addEventListener('submit', function (event) {
                const pesan = 'Reset QR ruangan {{ addslashes($ruangan->nama_ruangan) }}? QR yang sudah dicetak tidak akan berlaku lagi.';
                if (window.Swal) {
                    event.preventDefault();
                    window.Swal.fire({
                        title: 'Reset QR Ruangan?',
                        text: pesan,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#1e40af',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Ya, Reset QR',
                        cancelButtonText: 'Batal',
                    }).then((result) => {
                        if (result.isConfirmed) form.submit();
                    });
                } else if (!window.confirm(pesan)) {
                    event.preventDefault();
                }
            });
        })();
    </script>
</body>
</html>
