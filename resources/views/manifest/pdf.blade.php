<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Manifest {{ $rute->nama }}</title>
    <style>
        body { font-family: Helvetica, sans-serif; font-size: 10pt; }
        h1 { font-size: 13pt; margin: 0 0 2pt; }
        p { margin: 0 0 8pt; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 3pt 4pt; text-align: left; vertical-align: top; }
        tr { page-break-inside: avoid; }
        .bis + .bis { page-break-before: always; }
        .hadir { width: 34pt; }
        .ttd { width: 80pt; }
    </style>
</head>
<body>
@foreach ($manifest as ['bis' => $bis, 'penumpang' => $penumpang])
    <div class="bis">
        @php($judul = $bis ? "bis {$bis->nomor}" : 'Belum punya bis')
        <h1>Manifest {{ $tanda ? 'sementara ' : '' }}{{ $judul }}: Palangkaraya - {{ $rute->nama }}</h1>
        @if ($tanda)
            <p><strong>{{ $tanda }}</strong></p>
        @endif
        <p>{{ $program->nama }} · berangkat {{ $program->tanggal_berangkat->translatedFormat('j F Y') }} · {{ count($penumpang) }} penumpang</p>
        <table>
            <thead>
                {{-- Baris kepala berulang di tiap halaman, supaya lembar lepas tetap dikenali bisnya. --}}
                <tr><th colspan="{{ $tanda ? 7 : 9 }}">{{ $tanda ? 'SEMENTARA - ' : '' }}{{ ucfirst($judul) }} - {{ $rute->nama }}</th></tr>
                <tr><th>No</th><th>Kode</th><th>Nama</th><th>Usia</th><th>Balita</th><th>NIK</th><th>WhatsApp</th>@unless ($tanda)<th class="hadir">Hadir</th><th class="ttd">Tanda tangan</th>@endunless</tr>
            </thead>
            <tbody>
                @foreach ($penumpang as $p)
                    <tr>
                        <td>{{ $p['no'] }}</td>
                        <td>{{ $p['kode'] }}</td>
                        <td>{{ $p['nama'] }}</td>
                        <td>{{ $p['usia'] }}</td>
                        <td>{{ $p['balita'] ? 'Balita' : '' }}</td>
                        <td>{{ $p['nik'] }}</td>
                        <td>{{ $p['whatsapp'] }}</td>
                        @unless ($tanda)
                            <td></td>
                            <td></td>
                        @endunless
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endforeach
</body>
</html>
