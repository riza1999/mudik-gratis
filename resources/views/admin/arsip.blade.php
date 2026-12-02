@extends('layouts.app')
@section('judul', 'Arsip '.$program->nama)
@section('isi')
    <p><a href="/admin/arsip">← Arsip program</a></p>
    <h1>{{ $program->nama }}</h1>
    <p class="kecil">Hanya-baca. Diarsipkan {{ $program->diarsipkan_pada->translatedFormat('j F Y H.i') }} WIB; file KK sudah dihapus.
        @if ($program->dianonimkan_pada) Data pribadi sudah dihapus {{ $program->dianonimkan_pada->translatedFormat('j F Y') }}. @endif</p>
    <dl class="ringkas">
        <dt>Jadwal pendaftaran</dt>
        <dd>{{ $program->buka_pada->translatedFormat('j F Y H.i') }} sampai {{ $program->tutup_pada->translatedFormat('j F Y H.i') }} WIB</dd>
        <dt>Tanggal keberangkatan</dt>
        <dd>{{ $program->tanggal_berangkat->translatedFormat('j F Y') }}</dd>
    </dl>

    <h2>Ringkasan per rute</h2>
    @include('admin.dasbor-tabel', ['tautan' => false])

    <h2>Pendaftaran</h2>
    @if ($daftar->isEmpty())
        <p>Tidak ada pendaftaran.</p>
    @else
        <div class="tabel-bungkus">
            <table class="tabel-kartu">
                <thead><tr><th>Kode</th><th>Pendaftar</th><th>Rute</th><th>Penumpang</th><th>Status</th><th>Bis</th></tr></thead>
                <tbody>
                @foreach ($daftar as $pendaftaran)
                    <tr>
                        <td data-label="Kode"><a href="/admin/pendaftaran/{{ $pendaftaran->kode }}">{{ $pendaftaran->kode }}</a></td>
                        <td data-label="Pendaftar">{{ $pendaftaran->nama_pendaftar }}</td>
                        <td data-label="Rute">{{ $pendaftaran->rute->nama }}</td>
                        <td data-label="Penumpang">{{ $pendaftaran->penumpang_count }}</td>
                        <td data-label="Status">{{ $pendaftaran->status->labelSingkat() }}</td>
                        <td data-label="Bis">{{ $pendaftaran->nomor_bis_arsip ?? '—' }}</td>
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
