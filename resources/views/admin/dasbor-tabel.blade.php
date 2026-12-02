{{-- Tautan saringan hanya untuk program aktif. --}}
    <div class="tabel-bungkus">
        <table class="tabel-kartu dasbor">
            <thead>
            <tr>
                <th scope="col">Rute</th>
                <th scope="col">Pendaftar</th>
                @foreach ($daftarStatus as $status)
                    <th scope="col">{{ $status->labelSingkat() }}</th>
                @endforeach
                <th scope="col">Kursi terpakai</th>
                <th scope="col">Kuota</th>
                <th scope="col">Kuota tersisa</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($daftarRute as $rute)
                @php($perStatus = $jumlah->get($rute->id, collect()))
                <tr>
                    <th scope="row">{{ $rute->nama }}</th>
                    <td data-label="Pendaftar">@if ($tautan)<a href="/admin/pendaftaran?rute={{ $rute->id }}">@endif{{ $perStatus->sum() }}@if ($tautan)</a>@endif</td>
                    @foreach ($daftarStatus as $status)
                        <td data-label="{{ $status->labelSingkat() }}">@if ($tautan)<a href="/admin/pendaftaran?rute={{ $rute->id }}&amp;status={{ $status->value }}">@endif{{ $perStatus->get($status->value, 0) }}@if ($tautan)</a>@endif</td>
                    @endforeach
                    <td data-label="Kursi terpakai">{{ $rute->kursiTerpakai() }}</td>
                    <td data-label="Kuota">{{ $rute->kuota() }}</td>
                    <td data-label="Kuota tersisa">{{ $rute->sisaKuota() }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
