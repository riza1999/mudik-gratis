@extends('layouts.app')
@section('judul', 'Admin')
@section('isi')
    <h1>Admin</h1>
    <nav class="menu-admin">
        <a href="/admin/program">Program dan jadwal</a>
        <a href="/admin/bis">Bis dan kuota</a>
        <a href="/admin/pendaftaran">Pendaftaran</a>
        <a href="/admin/pembagian">Pembagian bis</a>
        <a href="/admin/log">Log audit</a>
        <a href="/admin/arsip">Arsip program</a>
        <a href="/admin/akun">Akun verifikator dan petugas check-in</a>
    </nav>

    <h2>Dasbor per rute</h2>
    <p class="kecil">Pendaftar dan kolom status menghitung pendaftaran (satu per KK). Kursi terpakai menghitung penumpang bukan balita dari pendaftaran menunggu dan diterima.</p>
    @if ($program)
        <p class="kecil">{{ $program->nama }} · jadwal pendaftaran {{ $program->statusJadwal()->label() }}{{ $program->ditutup_manual ? ' (tutup manual)' : '' }}</p>
    @else
        <p>Belum ada program aktif. <a href="/admin/program">Buat program</a>.</p>
    @endif

    @include('admin.dasbor-tabel', ['tautan' => true])
@endsection
