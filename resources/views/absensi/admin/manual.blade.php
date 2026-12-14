<x-app-layout>
    <x-slot name="breadcrumb">Absensi Manual</x-slot>

    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Absensi Manual</h1>
            <p class="mt-1 text-sm text-slate-600">Catat kehadiran tanpa scan untuk siswa maupun guru. Setiap entri dicatat di log koreksi.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-2xl">
        <form method="POST" action="{{ route('absensi.manual.store') }}" class="space-y-4 rounded-xl bg-white p-5 shadow-xs ring-1 ring-slate-200/80">
            @csrf

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="manual-jenis" class="mb-1.5 block text-sm font-medium text-slate-800">Jenis Absensi</label>
                    <select id="manual-jenis" name="jenis" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        <option value="siswa" @selected(old('jenis') === 'siswa')>Siswa</option>
                        <option value="guru" @selected(old('jenis') === 'guru')>Guru</option>
                    </select>
                </div>
                <div>
                    <label for="manual-mode" class="mb-1.5 block text-sm font-medium text-slate-800">Mode</label>
                    <select id="manual-mode" name="mode" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                        <option value="masuk" @selected(old('mode') === 'masuk')>Masuk</option>
                        <option value="pulang" @selected(old('mode') === 'pulang')>Pulang</option>
                    </select>
                </div>
            </div>

            <div id="manual-siswa">
                <label for="manual-student" class="mb-1.5 block text-sm font-medium text-slate-800">Siswa</label>
                <select id="manual-student" name="student_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Pilih siswa</option>
                    @foreach ($siswas as $siswa)
                        <option value="{{ $siswa->id }}" @selected((string) old('student_id') === (string) $siswa->id)>{{ $siswa->nama }} ({{ $siswa->nisn }})</option>
                    @endforeach
                </select>
            </div>

            <div id="manual-guru" hidden>
                <label for="manual-user" class="mb-1.5 block text-sm font-medium text-slate-800">Guru</label>
                <select id="manual-user" name="user_id" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="">Pilih guru</option>
                    @foreach ($gurus as $guru)
                        <option value="{{ $guru->id }}" @selected((string) old('user_id') === (string) $guru->id)>{{ $guru->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="manual-tanggal" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal</label>
                    <input id="manual-tanggal" name="tanggal" type="date" value="{{ old('tanggal') }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                </div>
                <div>
                    <label for="manual-waktu" class="mb-1.5 block text-sm font-medium text-slate-800">Waktu</label>
                    <input id="manual-waktu" name="waktu" type="datetime-local" value="{{ old('waktu') }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800" />
                </div>
            </div>

            <div>
                <label for="manual-status" class="mb-1.5 block text-sm font-medium text-slate-800">Status</label>
                <select id="manual-status" name="status" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:ring-2 focus:ring-inset focus:ring-blue-800">
                    <option value="hadir" @selected(old('status') === 'hadir')>Hadir (H)</option>
                    <option value="terlambat" @selected(old('status') === 'terlambat') id="status-terlambat">Terlambat (T)</option>
                    <option value="sakit" @selected(old('status') === 'sakit')>Sakit (S)</option>
                    <option value="izin" @selected(old('status') === 'izin')>Izin (I)</option>
                    <option value="alpa" @selected(old('status') === 'alpa')>Alpa (A)</option>
                </select>
                <p class="mt-1 text-xs text-slate-500">Guru tidak mengenal status terlambat.</p>
            </div>

            <div>
                <label for="manual-alasan" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan</label>
                <textarea id="manual-alasan" name="alasan" rows="2" maxlength="500" placeholder="Contoh: lupa scan, lapor ke piket" class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800">{{ old('alasan') }}</textarea>
            </div>

            <div>
                <label for="manual-keterangan" class="mb-1.5 block text-sm font-medium text-slate-800">Keterangan (opsional)</label>
                <input id="manual-keterangan" name="keterangan" type="text" maxlength="500" value="{{ old('keterangan') }}" class="block h-11 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800" />
            </div>

            <div class="flex items-center justify-end border-t border-slate-200 pt-4">
                <button type="submit" class="inline-flex h-11 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800">Simpan Absensi Manual</button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const jenis = document.getElementById('manual-jenis');
            const siswa = document.getElementById('manual-siswa');
            const guru = document.getElementById('manual-guru');
            const terlambat = document.getElementById('status-terlambat');

            function sesuaikan() {
                const untukGuru = jenis.value === 'guru';
                siswa.hidden = untukGuru;
                guru.hidden = ! untukGuru;
                siswa.querySelector('select').disabled = untukGuru;
                guru.querySelector('select').disabled = ! untukGuru;
                terlambat.disabled = untukGuru;
            }

            jenis.addEventListener('change', sesuaikan);
            sesuaikan();
        });
    </script>
</x-app-layout>
