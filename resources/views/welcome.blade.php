@extends('layouts.app')
@section('judul', 'Mudik Gratis')
@section('isi')
    @if (! $program)
        <h1>Mudik Gratis dari Palangkaraya</h1>
        <p>Belum ada program mudik gratis yang dibuka. Silakan cek lagi nanti.</p>
    @else
        @php($formatJam = 'j F Y H.i')
        <h1>{{ $program->nama }}</h1>
        @switch($program->statusJadwal())
            @case(\App\Enums\StatusJadwal::BelumDibuka)
                <p class="status status-belum">Pendaftaran belum dibuka. Dibuka {{ $program->buka_pada->translatedFormat($formatJam) }} WIB.</p>
                @break
            @case(\App\Enums\StatusJadwal::Buka)
                <p class="status status-buka">Pendaftaran dibuka sampai {{ $program->tutup_pada->translatedFormat($formatJam) }} WIB.</p>
                <p><a class="tombol" href="/daftar">Daftar sekarang</a></p>
                @break
            @case(\App\Enums\StatusJadwal::Ditutup)
                <p class="status status-tutup">Pendaftaran sudah ditutup.</p>
                @break
        @endswitch

        <dl class="ringkas">
            <dt>Jadwal pendaftaran</dt>
            <dd>{{ $program->buka_pada->translatedFormat($formatJam) }} – {{ $program->tutup_pada->translatedFormat($formatJam) }} WIB</dd>
            <dt>Tanggal keberangkatan</dt>
            <dd>{{ $program->tanggal_berangkat->translatedFormat('l, j F Y') }}</dd>
        </dl>

        <h2>Sisa kuota per rute</h2>
        <ul class="daftar-rute">
            @foreach ($daftarRute as $rute)
                <li><span>Palangkaraya → {{ $rute->nama }}</span> <strong>{{ $rute->penuh() ? 'Penuh' : $rute->sisaKuota().' kursi' }}</strong></li>
            @endforeach
        </ul>
    @endif
    <p><a href="/status">Cek status pendaftaran</a></p>
    @guest
        <p><a href="/login">Masuk (admin, verifikator, petugas check-in)</a></p>
    @endguest
@endsection
