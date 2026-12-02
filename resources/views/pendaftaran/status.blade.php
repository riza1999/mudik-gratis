@extends('layouts.app')
@section('judul', 'Status pendaftaran')
@section('isi')
    <p><a href="/">← Beranda</a></p>
    <h1>Status pendaftaran</h1>

    <div class="kartu">
        <p class="kecil">Kode pendaftaran</p>
        <p class="kode">{{ $pendaftaran->kode }}</p>
        <p class="kecil">Simpan kode ini. Hanya dengan kode ini Anda bisa membuka halaman status.</p>
    </div>

    <dl class="ringkas">
        <dt>Status</dt>
        <dd>{{ $pendaftaran->status->label() }}</dd>
        @if ($pendaftaran->status === \App\Enums\StatusPendaftaran::Ditolak && $pendaftaran->alasan_penolakan)
            <dt>Alasan penolakan</dt>
            <dd>{{ $pendaftaran->alasan_penolakan }}</dd>
        @endif
        <dt>Rute</dt>
        <dd>Palangkaraya → {{ $pendaftaran->rute->nama }}</dd>
        <dt>Penumpang</dt>
        <dd>
            <ol>
                @foreach ($pendaftaran->penumpang as $penumpang)
                    <li>
                        {{ $penumpang->nama }} · {{ $penumpang->usiaBerlaku() }} tahun
                        @if ($penumpang->balita()) <small>(balita, tidak memakai kursi)</small> @endif
                    </li>
                @endforeach
            </ol>
        </dd>
    </dl>
@endsection
