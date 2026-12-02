@extends('layouts.app')
@section('judul', 'Pendaftaran '.$pendaftaran->kode)
@section('isi')
    <p><a href="/admin/pendaftaran?rute={{ $pendaftaran->rute_id }}">← Pendaftaran {{ $pendaftaran->rute->nama }}</a></p>
    <h1>{{ $pendaftaran->nama_pendaftar }} <small class="kecil">{{ $pendaftaran->kode }}</small></h1>

    <div class="berdampingan">
        <section class="data">
            <p>
                {{-- Hanya membuka percakapan; tidak ada pesan yang dikirim otomatis. --}}
                <a class="tombol" href="{{ $pendaftaran->tautanWhatsapp() }}" target="_blank" rel="noopener noreferrer">Hubungi lewat WhatsApp</a>
            </p>
            <dl class="ringkas">
                <dt>Status</dt>
                <dd>{{ $pendaftaran->status->label() }}</dd>
                @if ($pendaftaran->alasan_penolakan)
                    <dt>Alasan penolakan</dt>
                    <dd>{{ $pendaftaran->alasan_penolakan }}</dd>
                @endif
                <dt>Rute</dt>
                <dd>Palangkaraya → {{ $pendaftaran->rute->nama }}</dd>
                <dt>Nomor KK</dt>
                <dd>{{ $pendaftaran->nomor_kk }}</dd>
                <dt>Nomor WhatsApp</dt>
                <dd>{{ $pendaftaran->nomorWhatsappLokal() }}</dd>
                <dt>Diajukan</dt>
                <dd>{{ $pendaftaran->diajukan_pada->translatedFormat('j F Y H.i') }} WIB</dd>
            </dl>

            <h2>Penumpang</h2>
            <ol class="daftar-penumpang">
                @foreach ($pendaftaran->penumpang as $penumpang)
                    <li>
                        <strong>{{ $penumpang->nama }}</strong><br>
                        NIK {{ $penumpang->nik }} · {{ $penumpang->usiaBerlaku() }} tahun
                        @if ($penumpang->balita()) (balita) @endif
                        @if ($penumpang->usia_koreksi !== null) <small>dikoreksi, hasil hitung NIK {{ $penumpang->usia }} tahun</small> @endif
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="file-kk">
            <h2>File KK</h2>
            {{-- Tidak dimuat otomatis: setiap pembukaan file KK tercatat di log audit. --}}
            <p><a class="tombol" href="/kk/{{ $pendaftaran->kode }}" target="_blank" rel="noopener">Buka file KK</a></p>
        </section>
    </div>
@endsection
