@extends('layouts.app')
@section('judul', 'Log audit')
@section('isi')
    <p><a href="/admin">← Admin</a></p>
    <h1>Log audit</h1>

    @if ($galatSaring)
        <div class="galat" role="alert">@foreach ($galatSaring as $galat) <p>{{ $galat }}</p> @endforeach</div>
    @endif
    <form method="get" action="/admin/log" class="saring">
        <label>Pengguna
            <select name="pengguna">
                <option value="">Semua</option>
                @foreach ($daftarPengguna as $pengguna)
                    <option value="{{ $pengguna->id }}" @selected((int) ($saring['pengguna'] ?? 0) === $pengguna->id)>{{ $pengguna->name }} ({{ $pengguna->username }})</option>
                @endforeach
            </select>
        </label>
        <label>Aksi
            <select name="aksi">
                <option value="">Semua</option>
                @foreach ($daftarAksi as $aksi)
                    <option value="{{ $aksi->value }}" @selected(($saring['aksi'] ?? null) === $aksi->value)>{{ $aksi->label() }}</option>
                @endforeach
            </select>
        </label>
        <label>Dari tanggal <input type="date" name="dari" value="{{ $saring['dari'] ?? '' }}"></label>
        <label>Sampai tanggal <input type="date" name="sampai" value="{{ $saring['sampai'] ?? '' }}"></label>
        <button type="submit">Saring</button>
    </form>

    @if ($log->isEmpty())
        <p>Tidak ada catatan.</p>
    @else
        <div class="tabel-bungkus">
            <table class="tabel-kartu">
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Ringkasan</th></tr></thead>
                <tbody>
                @foreach ($log as $catatan)
                    <tr>
                        <td data-label="Waktu">{{ $catatan->dicatat_pada->translatedFormat('j M Y H.i') }}</td>
                        <td data-label="Pengguna">{{ $catatan->pengguna?->name ?? '—' }}</td>
                        <td data-label="Aksi">{{ $catatan->aksi->label() }}</td>
                        <td data-label="Objek">{{ $catatan->objek }}</td>
                        <td data-label="Ringkasan">@if ($catatan->ringkasan){{ $catatan->ringkasan }}@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <nav class="aksi" aria-label="Halaman log">
            @if ($log->previousPageUrl()) <a href="{{ $log->previousPageUrl() }}">← Lebih baru</a> @endif
            <span class="kecil">Halaman {{ $log->currentPage() }} dari {{ $log->lastPage() }}</span>
            @if ($log->nextPageUrl()) <a href="{{ $log->nextPageUrl() }}">Lebih lama →</a> @endif
        </nav>
    @endif
@endsection
