@extends('layouts.app')
@section('judul', 'Cari pendaftaran')
@section('isi')
    <p><a href="/verifikator">← Antrean</a></p>
    <h1>Cari pendaftaran</h1>
    @include('verifikator.formulir-cari', ['cari' => $cari])

    @if ($hasil->isEmpty())
        <p>Tidak ada pendaftaran yang cocok dengan “{{ $cari }}”.</p>
    @else
        <ol class="antrean">
            @foreach ($hasil as $pendaftaran)
                <li>
                    <a href="/verifikator/pendaftaran/{{ $pendaftaran->kode }}">{{ $pendaftaran->nama_pendaftar }}</a>
                    <small>{{ $pendaftaran->kode }} · {{ $pendaftaran->rute->nama }} · {{ $pendaftaran->status->label() }}</small>
                </li>
            @endforeach
        </ol>
    @endif
@endsection
