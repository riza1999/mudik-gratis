@if ($daftar->isEmpty())
    <p class="kecil">Kosong.</p>
@else
    <ol class="antrean">
        @foreach ($daftar as $pendaftaran)
            <li>
                <a href="/admin/pendaftaran/{{ $pendaftaran->kode }}">{{ $pendaftaran->kode }}</a> · {{ $pendaftaran->nama_pendaftar }}
                <small>{{ $pendaftaran->kursiTerpakai() }} kursi · {{ $pendaftaran->penumpang->count() }} penumpang</small>
                @if (! $pembagian->diumumkan() || $pendaftaran->bis_id === null)
                    <form method="post" action="/admin/pendaftaran/{{ $pendaftaran->kode }}/bis" class="pindah"
                          @if ($pembagian->diumumkan()) onsubmit="return confirm('Tempatkan pendaftaran ini? Setelah ditempatkan tidak bisa dipindah.')" @endif>
                        @csrf
                        @method('put')
                        <label class="kecil">Ke bis
                            <select name="bis_id">
                                @foreach ($daftarBis as $bis)
                                    <option value="{{ $bis->id }}" @selected($pendaftaran->bis_id === $bis->id)>{{ $bis->nomor }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit">{{ $pembagian->diumumkan() ? 'Tempatkan' : 'Pindahkan' }}</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ol>
@endif
