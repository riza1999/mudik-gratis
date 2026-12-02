@extends('layouts.app')
@section('judul', 'Arsip program')
@section('isi')
    <p><a href="/admin">← Admin</a></p>
    <h1>Arsip program</h1>
    @if ($daftar->isEmpty())
        <p>Belum ada program yang diarsipkan.</p>
    @else
        <ul>
            @foreach ($daftar as $program)
                <li><a href="/admin/arsip/{{ $program->id }}">{{ $program->nama }}</a> · berangkat {{ $program->tanggal_berangkat->translatedFormat('j F Y') }}</li>
            @endforeach
        </ul>
    @endif
@endsection
