@foreach ($cards as $card)
    <section class="kartu-depan">
        <div class="kop">
            <div class="sekolah">{{ config('school.name') }}</div>
            <div class="alamat-sekolah">{{ config('school.address') }}</div>
        </div>

        <div class="judul">KARTU ABSEN SISWA</div>

        <div class="foto">
            @if (! empty($card['foto']))
                <img src="{{ asset('storage/'.ltrim($card['foto'], '/')) }}" alt="Foto {{ $card['nama'] }}">
            @else
                <span class="initial">{{ strtoupper(substr($card['nama'], 0, 1)) }}</span>
            @endif
        </div>

        <div class="baris"><span class="label">Nama</span> <span class="nilai">{{ $card['nama'] }}</span></div>
        <div class="baris"><span class="label">NISN</span> <span class="nilai">{{ $card['nisn'] ?: '-' }}</span></div>
        <div class="baris"><span class="label">Kelas</span> <span class="nilai">{{ $card['kelas'] }}</span></div>

        <div class="qr">{!! $card['qr'] !!}</div>
        <div class="qr-label">Pindai untuk absen masuk &amp; pulang</div>

        <div class="footer">Kartu ini milik sekolah, tidak boleh dipindahkan.</div>
    </section>
@endforeach
