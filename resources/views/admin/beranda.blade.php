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
        <a href="/admin/akun">Akun verifikator dan petugas check-in</a>
    </nav>

    <h2>Dasbor per rute</h2>
    <p class="kecil">Pendaftar dan kolom status menghitung pendaftaran (satu per KK). Kursi terpakai menghitung penumpang bukan balita dari pendaftaran menunggu dan diterima.</p>
    @if ($program)
        <p class="kecil">{{ $program->nama }} · jadwal pendaftaran {{ $program->statusJadwal()->label() }}{{ $program->ditutup_manual ? ' (tutup manual)' : '' }}</p>
    @else
        <p>Belum ada program aktif. <a href="/admin/program">Buat program</a>.</p>
    @endif

    <div class="tabel-bungkus">
        <table class="tabel-kartu dasbor">
            <thead>
            <tr>
                <th scope="col">Rute</th>
                <th scope="col">Pendaftar</th>
                @foreach ($daftarStatus as $status)
                    <th scope="col">{{ $status->labelSingkat() }}</th>
                @endforeach
                <th scope="col">Kursi terpakai</th>
                <th scope="col">Kuota</th>
                <th scope="col">Kuota tersisa</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($daftarRute as $rute)
                @php($perStatus = $jumlah->get($rute->id, collect()))
                <tr>
                    <th scope="row">{{ $rute->nama }}</th>
                    <td data-label="Pendaftar"><a href="/admin/pendaftaran?rute={{ $rute->id }}">{{ $perStatus->sum() }}</a></td>
                    @foreach ($daftarStatus as $status)
                        <td data-label="{{ $status->labelSingkat() }}"><a href="/admin/pendaftaran?rute={{ $rute->id }}&amp;status={{ $status->value }}">{{ $perStatus->get($status->value, 0) }}</a></td>
                    @endforeach
                    <td data-label="Kursi terpakai">{{ $rute->kursiTerpakai() }}</td>
                    <td data-label="Kuota">{{ $rute->kuota() }}</td>
                    <td data-label="Kuota tersisa">{{ $rute->sisaKuota() }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
