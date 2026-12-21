@foreach ($cards as $card)
    <section class="kartu-belakang">
        <div class="back-header">
            <div class="back-title">
                KARTU PELAJAR
                <small>{{ config('school.name') }} &mdash; NPSN {{ config('school.npsn') }}</small>
            </div>
        </div>

        <div class="back-body">
            <div class="back-left">
                <div class="back-row">
                    <div class="label">Nama Lengkap</div>
                    <div class="back-value">{{ $card['nama'] }}</div>
                </div>
                <div class="back-row">
                    <div class="label">Tempat, Tanggal Lahir</div>
                    <div class="back-value">{{ $card['ttl'] ?: '-' }}</div>
                </div>
                <div class="back-row">
                    <div class="label">NISN</div>
                    <div class="back-value">{{ $card['nisn'] ?: '-' }}</div>
                </div>
                <div class="back-row">
                    <div class="label">Alamat</div>
                    <div class="back-value">{{ $card['alamat'] ?: '-' }}</div>
                </div>
            </div>
            <div class="back-right">
                <div class="label">Akun Login Sistem Web</div>
                <div class="kredensial">
                    <div class="label">Username</div>
                    <div class="back-value">{{ $card['username'] }}</div>
                </div>
                <div class="kredensial">
                    <div class="label">Password</div>
                    <div class="back-value">{{ $card['password'] }}</div>
                </div>
            </div>
        </div>

        <div class="footer">Simpan kartu ini. Username &amp; password bersifat rahasia. Password awal = tanggal lahir (Y-m-d).</div>
    </section>
@endforeach
