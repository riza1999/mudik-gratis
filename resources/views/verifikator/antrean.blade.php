@extends('layouts.app')
@section('judul', 'Verifikator')
@section('isi')
    <h1>Verifikator</h1>
    @include('verifikator.formulir-cari', ['cari' => ''])
    <h2>Antrean menunggu verifikasi</h2>
    @foreach ($daftarRute as $rute)
        @php($antrean = $menungguPerRute->get($rute->id, collect()))
        <section class="kartu">
            <h3>Palangkaraya → {{ $rute->nama }} <small>({{ $antrean->count() }} menunggu, sisa kuota {{ $rute->sisaKuota() }} kursi)</small></h3>
            @if ($antrean->isEmpty())
                <p class="kecil">Tidak ada pendaftaran yang menunggu.</p>
            @else
                <ol class="antrean">
                    @foreach ($antrean as $pendaftaran)
                        <li>
                            <a href="/verifikator/pendaftaran/{{ $pendaftaran->kode }}">{{ $pendaftaran->nama_pendaftar }}</a>
                            <small>{{ $pendaftaran->kode }} · {{ $pendaftaran->penumpang->count() }} penumpang · diajukan {{ $pendaftaran->diajukan_pada->translatedFormat('j M H.i') }}</small>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    @endforeach
@endsection
