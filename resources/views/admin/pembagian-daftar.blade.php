@extends('layouts.app')
@section('judul', 'Pembagian bis')
@section('isi')
    <p><a href="/admin">← Admin</a></p>
    <h1>Pembagian bis</h1>
    <ul class="daftar-rute">
        @foreach ($daftarRute as $rute)
            <li>
                <a href="/admin/pembagian/{{ $rute->id }}">{{ $rute->nama }}</a>
                <small>
                    {{ $diterima->get($rute->id, 0) }} diterima · {{ $menunggu->get($rute->id, 0) }} menunggu ·
                    @php($p = $pembagian->get($rute->id))
                    @if (! $p) Belum ada pembagian
                    @elseif ($p->diumumkan()) Diumumkan {{ $p->diumumkan_pada->translatedFormat('j M H.i') }}
                    @else Draf dibuat {{ $p->dibuat_pada->translatedFormat('j M H.i') }}
                    @endif
                </small>
            </li>
        @endforeach
    </ul>
@endsection
