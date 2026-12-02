@if ($daftar->isEmpty())
    <p class="kecil">Kosong.</p>
@else
    <ol class="antrean">
        @foreach ($daftar as $pendaftaran)
            <li>
                <a href="/admin/pendaftaran/{{ $pendaftaran->kode }}">{{ $pendaftaran->kode }}</a> · {{ $pendaftaran->nama_pendaftar }}
                <small>{{ $pendaftaran->kursiTerpakai() }} kursi · {{ $pendaftaran->penumpang->count() }} penumpang</small>
                @unless ($pembagian->diumumkan())
                    <form method="post" action="/admin/pendaftaran/{{ $pendaftaran->kode }}/bis" class="pindah">
                        @csrf
                        @method('put')
                        <label class="kecil">Ke bis
                            <select name="bis_id">
                                @foreach ($daftarBis as $bis)
                                    <option value="{{ $bis->id }}" @selected($pendaftaran->bis_id === $bis->id)>{{ $bis->nomor }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit">Pindahkan</button>
                    </form>
                @endunless
            </li>
        @endforeach
    </ol>
@endif
