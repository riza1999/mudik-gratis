@extends('layouts.app')
@section('judul', 'Program')
@section('isi')
    <p><a href="/admin">← Admin</a></p>
    <h1>{{ $program ? 'Program aktif' : 'Buat program' }}</h1>

    @if ($program)
        @php($status = $program->statusJadwal())
        <p>Jadwal pendaftaran: <strong>{{ $status->label() }}{{ $program->ditutup_manual ? ' (tutup manual)' : '' }}</strong></p>
        @error('program') <p class="galat">{{ $message }}</p> @enderror
        @if ($program->ditutup_manual && ! $bisaBukaKembali)
            <p class="kecil">Pendaftaran tidak bisa dibuka lagi: sudah ada pembagian yang diumumkan.</p>
        @elseif ($program->ditutup_manual)
            <form method="post" action="/admin/program/buka-kembali">
                @csrf
                <button type="submit">Batalkan tutup manual</button>
            </form>
        @elseif ($status === \App\Enums\StatusJadwal::Buka)
            <form method="post" action="/admin/program/tutup" onsubmit="return confirm('Tutup pendaftaran sekarang? Pendaftar tidak bisa mengirim formulir lagi.')">
                @csrf
                <button type="submit" class="bahaya">Tutup pendaftaran sekarang</button>
            </form>
        @endif
    @endif

    <form method="post" action="/admin/program" class="formulir">
        @csrf
        @if ($program) @method('put') @endif
        <label>Nama program
            <input name="nama" value="{{ old('nama', $program?->nama) }}" required>
        </label>
        @error('nama') <p class="galat">{{ $message }}</p> @enderror
        <label>Jadwal buka (WIB)
            <input name="buka_pada" type="datetime-local" value="{{ old('buka_pada', $program?->buka_pada->format('Y-m-d\TH:i')) }}" required>
        </label>
        @error('buka_pada') <p class="galat">{{ $message }}</p> @enderror
        <label>Jadwal tutup (WIB)
            <input name="tutup_pada" type="datetime-local" value="{{ old('tutup_pada', $program?->tutup_pada->format('Y-m-d\TH:i')) }}" required>
        </label>
        @error('tutup_pada') <p class="galat">{{ $message }}</p> @enderror
        <label>Tanggal keberangkatan
            <input name="tanggal_berangkat" type="date" value="{{ old('tanggal_berangkat', $program?->tanggal_berangkat->format('Y-m-d')) }}" required>
        </label>
        @error('tanggal_berangkat') <p class="galat">{{ $message }}</p> @enderror
        <button type="submit">{{ $program ? 'Simpan perubahan' : 'Buat program' }}</button>
    </form>

    @if ($program && $status !== \App\Enums\StatusJadwal::Buka)
        <h2>Arsipkan program</h2>
        <p class="kecil">Setelah diarsipkan, program hanya bisa dibaca dan semua file KK dihapus. Tidak bisa dibatalkan.</p>
        <form method="post" action="/admin/program/arsip" onsubmit="return confirm('Arsipkan program ini? Semua file KK dihapus permanen dan program tidak bisa diubah lagi.')">
            @csrf
            <button type="submit" class="bahaya">Arsipkan program</button>
        </form>
    @endif
@endsection
