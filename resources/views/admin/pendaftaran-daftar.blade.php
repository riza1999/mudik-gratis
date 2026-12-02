@extends('layouts.app')
@section('judul', 'Pendaftaran')
@section('isi')
    <p><a href="/admin">← Admin</a></p>
    <h1>Pendaftaran</h1>

    <form method="get" action="/admin/pendaftaran" class="saring">
        <label>Rute
            <select name="rute">
                <option value="">Semua</option>
                @foreach ($daftarRute as $pilihan)
                    <option value="{{ $pilihan->id }}" @selected($rute?->id === $pilihan->id)>{{ $pilihan->nama }}</option>
                @endforeach
            </select>
        </label>
        <label>Status
            <select name="status">
                <option value="">Semua</option>
                @foreach ($daftarStatus as $pilihan)
                    <option value="{{ $pilihan->value }}" @selected($status === $pilihan)>{{ $pilihan->labelSingkat() }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">Saring</button>
    </form>

    @if ($daftar->isEmpty())
        <p>Tidak ada pendaftaran.</p>
    @else
        <div class="tabel-bungkus">
            <table class="tabel-kartu">
                <thead><tr><th>Kode</th><th>Pendaftar</th><th>Rute</th><th>Penumpang</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($daftar as $pendaftaran)
                    <tr>
                        <td data-label="Kode"><a href="/admin/pendaftaran/{{ $pendaftaran->kode }}">{{ $pendaftaran->kode }}</a></td>
                        <td data-label="Pendaftar">{{ $pendaftaran->nama_pendaftar }}</td>
                        <td data-label="Rute">{{ $pendaftaran->rute->nama }}</td>
                        <td data-label="Penumpang">{{ $pendaftaran->penumpang_count }}</td>
                        <td data-label="Status">{{ $pendaftaran->status->labelSingkat() }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <nav class="aksi" aria-label="Halaman pendaftaran">
            @if ($daftar->previousPageUrl()) <a href="{{ $daftar->previousPageUrl() }}">← Sebelumnya</a> @endif
            <span class="kecil">Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }}</span>
            @if ($daftar->nextPageUrl()) <a href="{{ $daftar->nextPageUrl() }}">Berikutnya →</a> @endif
        </nav>
    @endif
@endsection
