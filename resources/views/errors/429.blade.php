@extends('layouts.app')
@section('judul', 'Terlalu banyak percobaan')
@section('isi')
    <h1>Terlalu banyak percobaan</h1>
    <p class="status status-tutup" role="alert">
        Terlalu banyak permintaan dari perangkat atau jaringan Anda. Coba lagi dalam {{ $exception->getHeaders()['Retry-After'] ?? 60 }} detik.
    </p>
    <p><a href="/">← Beranda</a></p>
@endsection
