<x-app-layout>
    <x-slot name="breadcrumb">Manajemen Profil</x-slot>

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Kontak &amp; Peta</h1>
                <p class="mt-1 text-sm text-slate-600">Alamat, telepon, email, WhatsApp, jam layanan, dan peta Google Maps.</p>
            </div>
            <a
                href="{{ url('/') }}"
                target="_blank"
                rel="noopener"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors duration-150 hover:bg-slate-50"
            >
                <span>Lihat halaman</span>
            </a>
        </div>
    </x-slot>

    <div class="space-y-4">

<form
                id="modul-kontak"
                method="POST"
                action="{{ route('admin.profile_sekolah.kontak.update') }}"
                class="scroll-mt-24 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80"
            >
                @csrf
                @method('PUT')

                <div
                    class="flex w-full items-center justify-between gap-3 border-b border-slate-200 p-5 text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                >
                    <span class="min-w-0">
                        <span class="block text-base font-semibold text-slate-900">Kontak &amp; Peta</span>
                        <span class="mt-0.5 block text-sm text-slate-600">Alamat, telepon, email, WhatsApp, jam layanan, dan peta Google Maps.</span>
                    </span>
                    
                </div>

                <div id="panel-kontak" class="space-y-5 p-5">
                    <div>
                        <label for="school-address" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat Sekolah</label>
                        <textarea
                            id="school-address"
                            name="address"
                            rows="3"
                            placeholder="Contoh: Jl. Raya Cipatat, Kec. Cipatat, Kab. Bandung Barat"
                            class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 text-sm leading-relaxed text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        >{{ old('address', $profile->address) }}</textarea>
                        <p class="mt-1.5 text-xs text-slate-500">Dipakai juga untuk membuat peta otomatis bila kode embed kosong.</p>
                        @error('address')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="school-phone" class="mb-1.5 block text-sm font-medium text-slate-800">Nomor Telepon</label>
                            <input
                                id="school-phone"
                                name="phone"
                                type="tel"
                                value="{{ old('phone', $profile->phone) }}"
                                placeholder="Contoh: (022) 1234567"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('phone')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="school-whatsapp" class="mb-1.5 block text-sm font-medium text-slate-800">WhatsApp</label>
                            <input
                                id="school-whatsapp"
                                name="whatsapp"
                                type="tel"
                                value="{{ old('whatsapp', $profile->whatsapp) }}"
                                placeholder="Contoh: 0812-3456-7890"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            <p class="mt-1.5 text-xs text-slate-500">Ditampilkan sebagai tombol WhatsApp (wa.me).</p>
                            @error('whatsapp')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="school-email" class="mb-1.5 block text-sm font-medium text-slate-800">Email Sekolah</label>
                            <input
                                id="school-email"
                                name="email"
                                type="email"
                                value="{{ old('email', $profile->email) }}"
                                placeholder="Contoh: info@smpn3cipatat.sch.id"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('email')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="school-operational-hours" class="mb-1.5 block text-sm font-medium text-slate-800">Jam Layanan</label>
                            <input
                                id="school-operational-hours"
                                name="operational_hours"
                                type="text"
                                value="{{ old('operational_hours', $profile->operational_hours) }}"
                                placeholder="Contoh: Senin–Jumat, 07.00–15.00 WIB"
                                class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                            />
                            @error('operational_hours')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="school-map-embed" class="mb-1.5 block text-sm font-medium text-slate-800">Kode Embed Peta (Google Maps)</label>
                        <textarea
                            id="school-map-embed"
                            name="map_embed_url"
                            rows="3"
                            placeholder="Tempel URL embed atau kode &lt;iframe ...&gt; dari Google Maps"
                            class="block w-full rounded-lg border-0 bg-slate-50 px-3 py-2.5 font-mono text-xs leading-relaxed text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        >{{ old('map_embed_url', $profile->map_embed_url) }}</textarea>
                        <p class="mt-1.5 text-xs text-slate-500">Buka Google Maps → Bagikan → Sematkan peta → salin kode iframe atau URL-nya. Kosongkan untuk membuat peta otomatis dari alamat di atas.</p>
                        @error('map_embed_url')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="school-map-url" class="mb-1.5 block text-sm font-medium text-slate-800">Tautan Buka di Google Maps</label>
                        <input
                            id="school-map-url"
                            name="map_url"
                            type="text"
                            value="{{ old('map_url', $profile->map_url) }}"
                            placeholder="Kosongkan untuk dibuat otomatis dari alamat"
                            class="block h-10 w-full rounded-lg border-0 bg-slate-50 px-3 text-sm text-slate-900 ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-inset focus:ring-blue-800"
                        />
                        <p class="mt-1.5 text-xs text-slate-500">Dipakai untuk tombol “Buka di Google Maps” / “Lihat rute”.</p>
                        @error('map_url')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>


                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-200 pt-4">
                        <button
                            type="submit"
                            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-blue-800 px-4 text-sm font-medium text-white shadow-xs transition-colors duration-150 hover:bg-blue-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800"
                        >
                            Simpan Kontak
                        </button>
                    </div>
                </div>
            </form>
    </div>

</x-app-layout>
