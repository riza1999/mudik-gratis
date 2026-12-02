@extends('layouts.app')
@section('judul', 'Pendaftaran '.$pendaftaran->kode)
@section('isi')
    <p><a href="/verifikator">← Antrean</a></p>
    <h1>{{ $pendaftaran->nama_pendaftar }} <small class="kecil">{{ $pendaftaran->kode }}</small></h1>

    <div class="berdampingan">
        <section class="data">
            <dl class="ringkas">
                <dt>Status</dt>
                <dd>{{ $pendaftaran->status->label() }}</dd>
                <dt>Rute</dt>
                <dd>Palangkaraya → {{ $pendaftaran->rute->nama }} (sisa kuota {{ $sisaKuota }} kursi)</dd>
                <dt>Nomor KK</dt>
                <dd>{{ $pendaftaran->nomor_kk }}</dd>
                <dt>Nomor WhatsApp</dt>
                <dd>{{ $pendaftaran->nomor_whatsapp }}</dd>
            </dl>

            @error('pendaftaran') <p class="status status-tutup" role="alert">{{ $message }}</p> @enderror
            @if ($pendaftaran->alasan_penolakan)
                <p class="status status-tutup">Alasan penolakan: {{ $pendaftaran->alasan_penolakan }}</p>
            @endif

            <h2>Penumpang</h2>
            @error('usia') <p class="galat" role="alert">{{ $message }}</p> @enderror
            <ol class="daftar-penumpang">
                @foreach ($pendaftaran->penumpang as $penumpang)
                    <li>
                        <strong>{{ $penumpang->nama }}</strong><br>
                        NIK {{ $penumpang->nik }} · {{ $penumpang->usiaBerlaku() }} tahun
                        @if ($penumpang->balita()) (balita) @endif
                        @if ($penumpang->usia_koreksi !== null) <small>dikoreksi, hasil hitung NIK {{ $penumpang->usia }} tahun</small> @endif
                        @if ($pendaftaran->aktif())
                            <form method="post" action="/verifikator/pendaftaran/{{ $pendaftaran->kode }}/penumpang/{{ $penumpang->id }}/usia" class="aksi koreksi">
                                @csrf
                                <input name="usia" type="number" min="0" max="120" value="{{ $penumpang->usiaBerlaku() }}" required aria-label="Usia koreksi {{ $penumpang->nama }}">
                                <button type="submit">Koreksi usia</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ol>

        </section>

        <section class="file-kk">
            <h2>File KK</h2>
            <iframe src="/kk/{{ $pendaftaran->kode }}" title="File KK {{ $pendaftaran->kode }}"></iframe>
            <p class="kecil"><a href="/kk/{{ $pendaftaran->kode }}" target="_blank" rel="noopener">Buka di tab baru</a></p>
        </section>

        <section class="keputusan">
            @if ($pendaftaran->status === \App\Enums\StatusPendaftaran::Menunggu)
                <h2>Keputusan</h2>
                <form method="post" action="/verifikator/pendaftaran/{{ $pendaftaran->kode }}/terima">
                    @csrf
                    <input type="hidden" name="versi" value="{{ $pendaftaran->versi() }}">
                    <button type="submit">Terima</button>
                </form>

                <form method="post" action="/verifikator/pendaftaran/{{ $pendaftaran->kode }}/tolak" class="formulir">
                    @csrf
                    <input type="hidden" name="versi" value="{{ $pendaftaran->versi() }}">
                    <label>Alasan penolakan
                        <select name="alasan" required>
                            <option value="">Pilih alasan</option>
                            @foreach ($pilihanAlasan as $alasan)
                                <option value="{{ $alasan->value }}" @selected(old('alasan') === $alasan->value)>{{ $alasan->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                    @error('alasan') <p class="galat">{{ $message }}</p> @enderror
                    <label>Keterangan untuk pendaftar (wajib kalau memilih Lainnya)
                        <textarea name="catatan" rows="3" maxlength="500">{{ old('catatan') }}</textarea>
                    </label>
                    @error('catatan') <p class="galat">{{ $message }}</p> @enderror
                    <button type="submit" class="bahaya">Tolak</button>
                </form>
            @endif
        </section>
    </div>
@endsection
