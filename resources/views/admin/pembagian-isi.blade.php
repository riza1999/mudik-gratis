@if ($daftar->isEmpty())
    <p class="kecil">Kosong.</p>
@else
    <ol class="antrean">
        @foreach ($daftar as $pendaftaran)
            <li>
                <a href="/admin/pendaftaran/{{ $pendaftaran->kode }}">{{ $pendaftaran->kode }}</a> · {{ $pendaftaran->nama_pendaftar }}
                <small>{{ $pendaftaran->kursiTerpakai() }} kursi · {{ $pendaftaran->penumpang->count() }} penumpang</small>
            </li>
        @endforeach
    </ol>
@endif
