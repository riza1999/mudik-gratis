@extends('layouts.app')
@section('judul', 'Status pendaftaran')
@section('isi')
    <p><a href="/">← Beranda</a></p>
    <h1>Status pendaftaran</h1>

    <div class="kartu">
        <p class="kecil">Kode pendaftaran</p>
        <p class="kode">{{ $pendaftaran->kode }}</p>
        <p class="kecil">Simpan kode ini. Hanya dengan kode ini Anda bisa membuka halaman status.</p>
    </div>

    <dl class="ringkas">
        <dt>Status</dt>
        <dd>{{ $pendaftaran->status->label() }}</dd>
        @if ($pendaftaran->status === \App\Enums\StatusPendaftaran::Ditolak && $pendaftaran->alasan_penolakan)
            <dt>Alasan penolakan</dt>
            <dd>{{ $pendaftaran->alasan_penolakan }}</dd>
        @endif
        <dt>Rute</dt>
        <dd>Palangkaraya → {{ $pendaftaran->rute->nama }}</dd>
        @if ($pendaftaran->status === \App\Enums\StatusPendaftaran::Diterima)
            <dt>Bis</dt>
            <dd>{{ $nomorBis ?? ($pendaftaran->program->diarsipkan() ? '—' : 'Nomor bis akan diumumkan setelah pembagian bis selesai.') }}</dd>
        @endif
        <dt>Penumpang</dt>
        <dd>
            <ol>
                @foreach ($pendaftaran->penumpang as $penumpang)
                    <li>
                        {{ $penumpang->nama }} · {{ $penumpang->usiaBerlaku() }} tahun
                        @if ($penumpang->balita()) <small>(balita, tidak memakai kursi)</small> @endif
                    </li>
                @endforeach
            </ol>
        </dd>
    </dl>

    @if ($nomorBis && ! $pendaftaran->program->diarsipkan())
        <div class="kartu qr">
            <p class="kecil">Tunjukkan QR ini kepada petugas saat check-in.</p>
            <div role="img" aria-label="QR kode pendaftaran {{ $pendaftaran->kode }}">{!! \App\Support\QrKode::svg($pendaftaran->kode) !!}</div>
        </div>
    @endif

    @error('pendaftaran') <p class="status status-tutup" role="alert">{{ $message }}</p> @enderror

    @if ($pendaftaran->bisaDikirimUlang())
        <p><a class="tombol" href="/status/{{ $pendaftaran->kode }}/kirim-ulang">Perbaiki dan kirim ulang</a></p>
    @endif

    @if ($pendaftaran->bisaDibatalkan())
        <form method="post" action="/status/{{ $pendaftaran->kode }}/batal" class="batal"
              onsubmit="return confirm('Batalkan pendaftaran ini? Kursi Anda dikembalikan ke kuota dan pendaftaran ini tidak bisa dikirim ulang.')">
            @csrf
            <button type="submit" class="bahaya">Batalkan pendaftaran</button>
            <p class="kecil">Pendaftaran yang dibatalkan tidak bisa dikirim ulang. Nomor KK yang sama boleh mendaftar lagi selama pendaftaran buka.</p>
        </form>
    @endif
@endsection
