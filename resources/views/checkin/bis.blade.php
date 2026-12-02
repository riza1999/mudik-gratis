@extends('layouts.app')
@section('judul', "Check-in bis {$bis->nomor}")
@section('isi')
    <p><a href="/checkin">← Pilih bis</a></p>
    <h1>Bis {{ $bis->nomor }} · {{ $bis->rute->nama }}</h1>

    <p class="status status-belum">{{ $ringkasan }}</p>
    <p><a href="/checkin/bis/{{ $bis->id }}/manifest.pdf">Unduh manifest (PDF)</a></p>
    <form method="get" action="/checkin/bis/{{ $bis->id }}/pindai" class="aksi cari" id="form-pindai">
        <input name="kode" placeholder="Kode pendaftaran" aria-label="Kode pendaftaran" autocomplete="off" autocapitalize="characters">
        <button type="submit">Buka</button>
        <button type="button" id="tombol-pindai" hidden>Pindai QR</button>
    </form>
    <video id="kamera" class="kamera" playsinline muted hidden></video>
    <p class="galat" id="galat-kamera" role="alert" hidden></p>
    @error('kode') <p class="galat" role="alert">{{ $message }}</p> @enderror
    <form method="get" action="/checkin/bis/{{ $bis->id }}" class="aksi cari">
        <input name="cari" value="{{ $cari }}" placeholder="Nama atau kode pendaftaran" aria-label="Cari di bis ini">
        <button type="submit">Cari</button>
        @if ($cari !== '') <a href="/checkin/bis/{{ $bis->id }}">Tampilkan semua</a> @endif
    </form>
    @error('kehadiran') <p class="galat" role="alert">{{ $message }}</p> @enderror

    @forelse ($daftar as $pendaftaran)
        <div class="kartu" id="{{ $pendaftaran->kode }}">
            <h2>{{ $pendaftaran->nama_pendaftar }} <small>{{ $pendaftaran->kode }}</small></h2>
            <ol class="daftar-penumpang">
                @foreach ($pendaftaran->penumpang as $penumpang)
                    <li>
                        {{ $penumpang->nama }}
                        <small>
                            {{ $penumpang->usiaBerlaku() }} tahun · NIK {{ \App\Support\Samarkan::nik($penumpang->nik) }}
                            @if ($penumpang->balita()) · balita @endif
                        </small>
                        <form method="post" action="/checkin/penumpang/{{ $penumpang->id }}" class="aksi kehadiran">
                            @csrf
                            @method('put')
                            <input type="hidden" name="cari" value="{{ $cari }}">
                            @foreach (\App\Enums\Kehadiran::cases() as $pilihan)
                                <button type="submit" name="kehadiran" value="{{ $pilihan->value }}"
                                        class="{{ $penumpang->kehadiran === $pilihan ? 'terpilih '.$pilihan->value : '' }}"
                                        aria-pressed="{{ $penumpang->kehadiran === $pilihan ? 'true' : 'false' }}">{{ $pilihan->label() }}</button>
                            @endforeach
                        </form>
                    </li>
                @endforeach
            </ol>
            <form method="post" action="/checkin/bis/{{ $bis->id }}/pendaftaran/{{ $pendaftaran->kode }}/hadir-semua">
                @csrf
                <input type="hidden" name="cari" value="{{ $cari }}">
                <button type="submit">Hadir semua</button>
            </form>
        </div>
    @empty
        <p>{{ $cari === '' ? 'Tidak ada penumpang di bis ini.' : "Tidak ada yang cocok dengan “{$cari}” di bis ini." }}</p>
    @endforelse

    <script src="{{ asset('js/jsQR.js') }}" defer></script>
    <script src="{{ asset('js/pindai.js') }}" defer></script>
@endsection
