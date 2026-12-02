@extends('layouts.app')
@section('judul', 'Pembagian '.$rute->nama)
@section('isi')
    <p><a href="/admin/pembagian">← Pembagian bis</a></p>
    <h1>Pembagian bis Palangkaraya → {{ $rute->nama }}</h1>

    @error('pembagian') <p class="status status-tutup" role="alert">{{ $message }}</p> @enderror
    @if ($pesanBlokir && ! $errors->has('pembagian'))
        <p class="status status-tutup">{{ $pesanBlokir }}</p>
    @endif

    <form method="post" action="/admin/pembagian/{{ $rute->id }}"
          @if ($pembagian) onsubmit="return confirm('Buat ulang pembagian? Penempatan sekarang akan diganti.')" @endif>
        @csrf
        <button type="submit" @disabled($pesanBlokir)>{{ $pembagian ? 'Buat ulang pembagian' : 'Buat pembagian' }}</button>
    </form>

    @if (! $pembagian)
        <p>Belum ada pembagian untuk rute ini.</p>
    @else
        <p class="kecil">Draf dibuat {{ $pembagian->dibuat_pada->translatedFormat('j F Y H.i') }} WIB. Keluarga terbesar ditempatkan lebih dulu; satu pendaftaran tidak pernah dipecah.</p>

        @foreach ($daftarBis as $bis)
            @php($isi = $perBis->get($bis->id, collect()))
            @php($terisi = $isi->sum(fn ($p) => $p->kursiTerpakai()))
            <section class="kartu">
                <h2>Bis {{ $bis->nomor }} <small>terisi {{ $terisi }} dari {{ $bis->kapasitas }} kursi, sisa {{ max(0, $bis->kapasitas - $terisi) }}</small></h2>
                @if ($terisi > $bis->kapasitas)
                    <p class="status status-tutup">Kelebihan {{ $terisi - $bis->kapasitas }} kursi. Buat ulang pembagian.</p>
                @endif
                @include('admin.pembagian-isi', ['daftar' => $isi])
            </section>
        @endforeach

        @if ($tidakMuat->isNotEmpty())
            <section class="kartu tidak-muat">
                <h2>Tidak muat atau belum ditempatkan <small>{{ $tidakMuat->count() }} pendaftaran</small></h2>
                <p class="kecil">Pendaftaran ini tidak muat di bis mana pun tanpa dipecah, atau diterima setelah draf dibuat. Tambah bis atau kapasitas kalau perlu, lalu buat ulang pembagian.</p>
                @include('admin.pembagian-isi', ['daftar' => $tidakMuat])
            </section>
        @endif
    @endif
@endsection
