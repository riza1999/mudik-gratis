@extends('layouts.app')
@section('judul', 'Pembagian '.$rute->nama)
@section('isi')
    <p><a href="/admin/pembagian">← Pembagian bis</a></p>
    <h1>Pembagian bis Palangkaraya → {{ $rute->nama }}</h1>

    @error('pembagian') <p class="status status-tutup" role="alert">{{ $message }}</p> @enderror

    @if ($pembagian?->diumumkan())
        <p class="status status-buka">Diumumkan {{ $pembagian->diumumkan_pada->translatedFormat('j F Y H.i') }} WIB. Nomor bis tampil di halaman status pendaftar; penempatan yang sudah diumumkan tidak bisa diubah lagi.</p>
        <p><a href="/admin/manifest/{{ $rute->id }}">Lihat dan unduh manifest</a></p>
    @else
        @if ($pesanBlokir && ! $errors->has('pembagian'))
            <p class="status status-tutup">{{ $pesanBlokir }}</p>
        @endif

        <form method="post" action="/admin/pembagian/{{ $rute->id }}"
              @if ($pembagian) onsubmit="return confirm('Buat ulang pembagian? Penempatan sekarang, termasuk pemindahan manual, akan diganti.')" @endif>
            @csrf
            <button type="submit" @disabled($pesanBlokir)>{{ $pembagian ? 'Buat ulang pembagian' : 'Buat pembagian' }}</button>
        </form>
    @endif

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
                    <p class="status status-tutup">Kelebihan {{ $terisi - $bis->kapasitas }} kursi.@unless ($pembagian->diumumkan()) Pindahkan pendaftaran atau buat ulang pembagian.@endunless</p>
                @endif
                @include('admin.pembagian-isi', ['daftar' => $isi])
            </section>
        @endforeach

        @if ($tidakMuat->isNotEmpty())
            <section class="kartu tidak-muat">
                <h2>{{ $pembagian->diumumkan() ? 'Belum ditempatkan' : 'Tidak muat atau belum ditempatkan' }} <small>{{ $tidakMuat->count() }} pendaftaran</small></h2>
                @if ($pembagian->diumumkan())
                    <p class="kecil">Pendaftaran ini diterima setelah pembagian diumumkan. Tempatkan ke bis yang sisa kursinya cukup; tambah bis kalau perlu. Setelah ditempatkan tidak bisa dipindah.</p>
                @else
                    <p class="kecil">Pendaftaran ini tidak muat di bis mana pun tanpa dipecah, atau diterima setelah draf dibuat. Pindahkan ke bis yang sisa kursinya cukup, atau tambah bis atau kapasitas lalu buat ulang pembagian.</p>
                @endif
                @include('admin.pembagian-isi', ['daftar' => $tidakMuat])
            </section>
        @endif

        @unless ($pembagian->diumumkan())
            <section class="kartu">
                <h2>Umumkan</h2>
                <p class="kecil">Setelah diumumkan, nomor bis dan QR tampil di halaman status pendaftar, dan pembagian rute ini tidak bisa dibuat ulang atau diubah.</p>
                @if ($pesanBlokirUmumkan)
                    <p class="status status-tutup">{{ $pesanBlokirUmumkan }}</p>
                @endif
                <form method="post" action="/admin/pembagian/{{ $rute->id }}/umumkan"
                      onsubmit="return confirm('Umumkan pembagian rute {{ $rute->nama }}? Pembagian akan terkunci.')">
                    @csrf
                    <button type="submit" @disabled($pesanBlokirUmumkan)>Umumkan pembagian</button>
                </form>
            </section>
        @endunless
    @endif
@endsection
