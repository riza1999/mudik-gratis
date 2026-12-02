@extends('layouts.app')
@section('judul', 'Manifest '.$rute->nama)
@section('isi')
    <p><a href="/admin/pembagian/{{ $rute->id }}">← Pembagian {{ $rute->nama }}</a></p>
    <h1>Manifest Palangkaraya → {{ $rute->nama }}</h1>
    <p>Unduh seluruh rute:
        <a href="/admin/manifest/{{ $rute->id }}/pdf">PDF</a> ·
        <a href="/admin/manifest/{{ $rute->id }}/xlsx">Excel</a>
    </p>

    @foreach ($manifest as ['bis' => $bis, 'penumpang' => $penumpang])
        <section class="kartu">
            <h2>Bis {{ $bis->nomor }} <small>{{ count($penumpang) }} penumpang</small></h2>
            <p>Unduh:
                <a href="/admin/manifest/bis/{{ $bis->id }}/pdf">PDF</a> ·
                <a href="/admin/manifest/bis/{{ $bis->id }}/xlsx">Excel</a>
            </p>
            <table class="tabel-kartu">
                <thead>
                    <tr><th>No</th><th>Kode</th><th>Nama</th><th>Usia</th><th>Balita</th><th>NIK</th></tr>
                </thead>
                <tbody>
                    @foreach ($penumpang as $p)
                        <tr>
                            <td data-label="No">{{ $p['no'] }}</td>
                            <td data-label="Kode">{{ $p['kode'] }}</td>
                            <td data-label="Nama">{{ $p['nama'] }}</td>
                            <td data-label="Usia">{{ $p['usia'] }}</td>
                            <td data-label="Balita">{{ $p['balita'] ? 'Balita' : '' }}</td>
                            <td data-label="NIK">{{ $p['nik'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endforeach
@endsection
