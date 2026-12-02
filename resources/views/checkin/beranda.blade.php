@extends('layouts.app')
@section('judul', 'Petugas check-in')
@section('isi')
    <h1>Petugas check-in</h1>

    @forelse ($daftarRute as $rute)
        <div class="kartu">
            <h2>{{ $rute->nama }}</h2>
            <ul class="daftar-rute">
                @foreach ($rute->bisBerurutan() as $bis)
                    <li><a href="/checkin/bis/{{ $bis->id }}">Bis {{ $bis->nomor }}</a> <small>{{ $ringkasan[$bis->id] }}</small></li>
                @endforeach
            </ul>
        </div>
    @empty
        <p>Belum ada pembagian bis yang diumumkan.</p>
    @endforelse
@endsection
