@extends('layouts.app')
@section('judul', 'Admin')
@section('isi')
    <h1>Admin</h1>
    <ul>
        <li><a href="/admin/program">Program dan jadwal pendaftaran</a></li>
        <li><a href="/admin/bis">Bis dan kuota per rute</a></li>
        <li><a href="/admin/log">Log audit</a></li>
        <li><a href="/admin/akun">Akun verifikator dan petugas check-in</a></li>
    </ul>
@endsection
