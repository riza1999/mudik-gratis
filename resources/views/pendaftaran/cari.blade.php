@extends('layouts.app')
@section('judul', 'Cek status pendaftaran')
@section('isi')
    <p><a href="/">← Beranda</a></p>
    <h1>Cek status pendaftaran</h1>
    @isset($tidakDitemukan)
        <p class="status status-tutup" role="alert">Kode pendaftaran tidak ditemukan. Periksa lagi kode Anda.</p>
    @endisset
    <form method="get" action="/status" class="formulir">
        <label>Kode pendaftaran
            <input name="kode" autocomplete="off" autocapitalize="characters" required>
        </label>
        <button type="submit">Cek status</button>
    </form>
@endsection
