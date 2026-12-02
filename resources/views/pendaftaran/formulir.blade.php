@extends('layouts.app')
@section('judul', 'Daftar mudik gratis')
@section('isi')
    <p><a href="/">← Beranda</a></p>
    <h1>Formulir pendaftaran</h1>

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

        <form method="post" action="/daftar" enctype="multipart/form-data" class="formulir lebar">
            @csrf
            <fieldset>
                <legend>Data pendaftar</legend>
                <label>Nomor KK
                    <input name="nomor_kk" value="{{ old('nomor_kk') }}" inputmode="numeric" pattern="\d{16}" maxlength="16" required>
                </label>
                <label>Nama pendaftar
                    <input name="nama_pendaftar" value="{{ old('nama_pendaftar') }}" autocomplete="name" required>
                </label>
                <label>Nomor WhatsApp
                    <input name="nomor_whatsapp" value="{{ old('nomor_whatsapp') }}" type="tel" inputmode="tel" autocomplete="tel" placeholder="0812 3456 7890" required>
                </label>
            </fieldset>

            <fieldset>
                <legend>Rute</legend>
                @error('rute_id') <p class="galat">{{ $message }}</p> @enderror
                @foreach ($daftarRute as $rute)
                    @php($penuh = $rute->penuh())
                    <label class="pilihan {{ $penuh ? 'penuh' : '' }}">
                        <input type="radio" name="rute_id" value="{{ $rute->id }}"@if ($penuh) disabled @endif @checked(! $penuh && (int) old('rute_id') === $rute->id) required>
                        <span>Palangkaraya → {{ $rute->nama }}</span>
                        <small>{{ $penuh ? 'penuh' : 'sisa '.$rute->sisaKuota().' kursi' }}</small>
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
                            <input name="penumpang[{{ $i }}][nama]" value="{{ old("penumpang.$i.nama") }}" @required($i === 0) aria-label="Nama penumpang {{ $i + 1 }}">
                        </label>
                        @error("penumpang.$i.nama") <p class="galat">{{ $message }}</p> @enderror
                        <label>NIK
                            <input name="penumpang[{{ $i }}][nik]" value="{{ old("penumpang.$i.nik") }}" inputmode="numeric" pattern="\d{16}" maxlength="16" @required($i === 0) aria-label="NIK penumpang {{ $i + 1 }}">
                        </label>
                        @error("penumpang.$i.nik") <p class="galat">{{ $message }}</p> @enderror
                    </div>
                @endfor
            </fieldset>

            <fieldset>
                <legend>File KK</legend>
                <label>Foto atau scan KK (JPG, PNG, atau PDF, maksimal 5 MB)
                    <input name="file_kk" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required>
                </label>
            </fieldset>

            <fieldset>
                <legend>Persetujuan pemrosesan data pribadi</legend>
                <p class="kecil">
                    Data yang Anda isi (nomor KK, nama, NIK, nomor WhatsApp, dan file KK) dipakai Dinas Perhubungan
                    hanya untuk memverifikasi pendaftaran, membagi penumpang ke bis, dan mencatat kehadiran program ini,
                    sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi. File KK hanya bisa dilihat
                    petugas verifikasi dan admin. Data pribadi dihapus atau dianonimkan 90 hari setelah tanggal keberangkatan.
                </p>
                <label class="pilihan">
                    <input type="checkbox" name="setuju_pdp" value="1" @checked(old('setuju_pdp')) required>
                    <span>Saya sudah membaca dan menyetujui pemrosesan data pribadi di atas.</span>
                </label>
            </fieldset>

            <button type="submit">Kirim pendaftaran</button>
        </form>
    @endif
@endsection
