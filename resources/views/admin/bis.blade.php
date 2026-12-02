@extends('layouts.app')
@section('judul', 'Bis dan kuota')
@section('isi')
    <p><a href="/admin">← Admin</a></p>
    <h1>Bis dan kuota per rute</h1>
    @if ($errors->any())
        <div class="galat" role="alert">
            @foreach ($errors->all() as $galat) <p>{{ $galat }}</p> @endforeach
        </div>
    @endif

    @foreach ($daftarRute as $rute)
        <section class="kartu">
            <h2>Palangkaraya → {{ $rute->nama }} <small>(kuota {{ $rute->kuota() }} kursi)</small></h2>
            @if ($rute->bis->isEmpty())
                <p>Belum ada bis.</p>
            @else
                <div class="tabel-bungkus">
                    <table class="tabel-kartu">
                        <thead><tr><th>Nomor dan kapasitas</th><th>Hapus</th></tr></thead>
                        <tbody>
                        @foreach ($rute->bis->sortBy('nomor', SORT_NATURAL) as $bis)
                            <tr>
                                <td class="aksi" data-label="Bis">
                                    <form method="post" action="/admin/bis/{{ $bis->id }}">
                                        @csrf @method('put')
                                        <input name="nomor" value="{{ $bis->nomor }}" required maxlength="20" aria-label="Nomor bis">
                                        <input name="kapasitas" type="number" min="1" max="{{ \App\Models\Bis::KAPASITAS_MAKS }}" value="{{ $bis->kapasitas }}" required aria-label="Kapasitas bis {{ $bis->nomor }}">
                                        <button type="submit">Simpan</button>
                                    </form>
                                </td>
                                <td class="aksi">
                                    <form method="post" action="/admin/bis/{{ $bis->id }}" onsubmit="return confirm('Hapus bis {{ $bis->nomor }}?')">
                                        @csrf @method('delete')
                                        <button type="submit" class="bahaya">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <form method="post" action="/admin/bis" class="aksi tambah-bis">
                @csrf
                <input type="hidden" name="rute_id" value="{{ $rute->id }}">
                <input name="nomor" placeholder="Nomor" required maxlength="20" aria-label="Nomor bis baru di {{ $rute->nama }}">
                <input name="kapasitas" type="number" min="1" max="{{ \App\Models\Bis::KAPASITAS_MAKS }}" placeholder="Kursi" required aria-label="Kapasitas bis baru di {{ $rute->nama }}">
                <button type="submit">Tambah bis</button>
            </form>
        </section>
    @endforeach
@endsection
