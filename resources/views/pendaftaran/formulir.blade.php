@extends('layouts.app')
@section('judul', $pendaftaran ? 'Perbaiki pendaftaran' : 'Daftar mudik gratis')
@section('isi')
    {{-- Dipakai untuk pendaftaran baru ($pendaftaran null) dan kirim ulang setelah ditolak.
         Saat kirim ulang, nomor KK, NIK, dan WhatsApp tidak diisi ulang (siapa pun yang memegang
         kode bisa membuka halaman ini); yang lama hanya ditampilkan tersamar sebagai pengingat. --}}
    @php($nilai = fn (string $kolom) => old($kolom, $pendaftaran?->{$kolom}))
    @php($penumpangSemula = $pendaftaran?->penumpang->values())
    @if ($pendaftaran)
        <p><a href="/status/{{ $pendaftaran->kode }}">← Status pendaftaran</a></p>
        <h1>Perbaiki pendaftaran {{ $pendaftaran->kode }}</h1>
        <p class="status status-tutup">Alasan penolakan: {{ $pendaftaran->alasan_penolakan }}</p>
    @else
        <p><a href="/">← Beranda</a></p>
        <h1>Formulir pendaftaran</h1>
    @endif

    @error('formulir') <p class="status status-tutup" role="alert">{{ $message }}</p> @enderror

    @if (! $program)
        <p class="status status-tutup">Pendaftaran sedang tidak dibuka. Lihat jadwalnya di <a href="/">beranda</a>.</p>
    @else
        <p>{{ $program->nama }} · berangkat {{ $program->tanggal_berangkat->translatedFormat('l, j F Y') }} dari Palangkaraya.</p>

        @if ($errors->any())
            <div class="status status-tutup" role="alert">
                <p>Periksa lagi isian berikut:</p>
                <ul>@foreach ($errors->all() as $galat) <li>{{ $galat }}</li> @endforeach</ul>
            </div>
        @endif

        <form method="post" action="{{ $pendaftaran ? '/status/'.$pendaftaran->kode : '/daftar' }}" enctype="multipart/form-data" class="formulir lebar">
            @csrf
            @if ($pendaftaran) @method('put') @endif
            <fieldset>
                <legend>Data pendaftar</legend>
                <label>Nomor KK
                    <input name="nomor_kk" value="{{ old('nomor_kk') }}" inputmode="numeric" pattern="\d{16}" maxlength="16" required>
                </label>
                @if ($pendaftaran) <p class="kecil">Sebelumnya {{ \App\Support\Samarkan::nik($pendaftaran->nomor_kk) }}. Ketik ulang nomor lengkap.</p> @endif
                <label>Nama pendaftar
                    <input name="nama_pendaftar" value="{{ $nilai('nama_pendaftar') }}" autocomplete="name" required>
                </label>
                <label>Nomor WhatsApp
                    <input name="nomor_whatsapp" value="{{ old('nomor_whatsapp') }}" type="tel" inputmode="tel" autocomplete="tel" placeholder="0812 3456 7890" required>
                </label>
                @if ($pendaftaran) <p class="kecil">Sebelumnya {{ \App\Support\Samarkan::angka($pendaftaran->nomorWhatsappLokal(), 4, 4) }}. Ketik ulang nomor lengkap.</p> @endif
            </fieldset>

            <fieldset>
                <legend>Rute</legend>
                @error('rute_id') <p class="galat">{{ $message }}</p> @enderror
                @foreach ($daftarRute as $rute)
                    @php($penuh = $rute->penuh())
                    <label class="pilihan {{ $penuh ? 'penuh' : '' }}">
                        <input type="radio" name="rute_id" value="{{ $rute->id }}"@if ($penuh) disabled @endif @checked(! $penuh && (int) $nilai('rute_id') === $rute->id) required>
                        <span>Palangkaraya → {{ $rute->nama }}</span>
                        <small>{{ $rute->teksKuota() }}</small>
                    </label>
                @endforeach
            </fieldset>

            <fieldset>
                @php($maks = \App\Models\Pendaftaran::MAKS_PENUMPANG)
                <legend>Penumpang (1 sampai {{ $maks }} orang)</legend>
                <p class="kecil">
                    Isi nama dan NIK sesuai KK. Kosongkan baris yang tidak dipakai.
                    Balita (di bawah {{ \App\Models\Penumpang::BATAS_USIA_BALITA }} tahun pada tanggal keberangkatan) tidak memakai kursi, tetapi tetap dihitung dalam batas {{ $maks }} penumpang.
                </p>
                @for ($i = 0; $i < $maks; $i++)
                    <div class="baris-penumpang">
                        <p class="judul-baris">Penumpang {{ $i + 1 }}</p>
                        <label>Nama
                            <input name="penumpang[{{ $i }}][nama]" value="{{ old("penumpang.$i.nama", $penumpangSemula?->get($i)?->nama) }}" @required($i === 0) aria-label="Nama penumpang {{ $i + 1 }}">
                        </label>
                        @error("penumpang.$i.nama") <p class="galat">{{ $message }}</p> @enderror
                        <label>NIK
                            <input name="penumpang[{{ $i }}][nik]" value="{{ old("penumpang.$i.nik") }}" inputmode="numeric" pattern="\d{16}" maxlength="16" @required($i === 0) aria-label="NIK penumpang {{ $i + 1 }}">
                        </label>
                        @if ($penumpangSemula?->get($i)) <p class="kecil">Sebelumnya {{ \App\Support\Samarkan::nik($penumpangSemula->get($i)->nik) }}. Ketik ulang NIK lengkap.</p> @endif
                        @error("penumpang.$i.nik") <p class="galat">{{ $message }}</p> @enderror
                    </div>
                @endfor
            </fieldset>

            <fieldset>
                <legend>File KK</legend>
                <label>Foto atau scan KK (JPG, PNG, atau PDF, maksimal 5 MB)
                    <input name="file_kk" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" @required(! $pendaftaran)>
                </label>
                <p class="kecil" id="info-kk" role="status" hidden></p>
                @if ($pendaftaran)
                    <p class="kecil">Kosongkan kalau file KK yang sudah dikirim tidak perlu diganti.</p>
                @endif
            </fieldset>

            <fieldset>
                <legend>Persetujuan pemrosesan data pribadi</legend>
                <p class="kecil">
                    Data yang Anda isi (nomor KK, nama, NIK, nomor WhatsApp, dan file KK) dipakai Dinas Perhubungan
                    hanya untuk memverifikasi pendaftaran, membagi penumpang ke bis, dan mencatat kehadiran program ini,
                    sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi. File KK hanya bisa dilihat
                    petugas verifikasi dan admin. Data pribadi dihapus atau dianonimkan 90 hari setelah tanggal keberangkatan.
                </p>
                @if (\App\Support\Turnstile::aktif())
                    <p class="kecil">
                        Untuk mencegah pengiriman otomatis, formulir ini memakai Cloudflare Turnstile. Cloudflare, penyedia
                        di luar Dinas Perhubungan, menerima alamat IP dan informasi teknis browser Anda. Isian formulir dan
                        file KK tidak dikirim ke Cloudflare.
                    </p>
                @endif
                <label class="pilihan">
                    <input type="checkbox" name="setuju_pdp" value="1" @checked(old('setuju_pdp')) required>
                    <span>Saya sudah membaca dan menyetujui pemrosesan data pribadi di atas.</span>
                </label>
            </fieldset>

            @if (\App\Support\Turnstile::aktif())
                <fieldset>
                    <legend>Captcha</legend>
                    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-language="id" data-size="flexible"></div>
                    <noscript><p class="galat">Aktifkan JavaScript untuk menyelesaikan captcha.</p></noscript>
                    @error(\App\Support\Turnstile::ISIAN) <p class="galat">{{ $message }}</p> @enderror
                </fieldset>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @endif

            <p class="kecil">Pendaftaran yang sudah dikirim tidak bisa dibatalkan. Periksa lagi data Anda sebelum mengirim.</p>

            <button type="submit">{{ $pendaftaran ? 'Kirim ulang' : 'Kirim pendaftaran' }}</button>
        </form>
        <script src="{{ asset('js/kompres-kk.js') }}"></script>
    @endif
@endsection
