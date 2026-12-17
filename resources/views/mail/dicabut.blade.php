<x-mail::message>
# Halo Bapak/Ibu {{ $nama }},

@if ($keteranganMundur !== null)
Sesuai permintaan Anda (tidak jadi berangkat), penerimaan pendaftaran Anda sudah kami cabut. {{ $keteranganMundur }}
@else
Mohon maaf, penerimaan pendaftaran Anda **DICABUT**.

**Alasan:** {{ $alasan }}
@endif

**Program:** {{ $program }}<br>
**Rute:** Palangkaraya → {{ $rute }}<br>
**Kode pendaftaran:** {{ $kode }}

@if (! $bisaDikirimUlang)
Saat ini pendaftaran tidak bisa dikirim ulang. Anda tetap bisa melihat status pendaftaran.
@elseif ($ruteDitutup)
Pendaftaran rute {{ $rute }} sudah ditutup. Anda bisa memilih rute lain, memperbaiki data, dan mengirim ulang sebelum {{ $batas }} dari halaman status.
@else
@if ($keteranganMundur !== null)
Kalau masih ada anggota keluarga yang berangkat, Anda bisa mengirim ulang sebelum {{ $batas }} dari halaman status.
@else
Anda bisa memperbaiki data atau memilih rute lain, lalu mengirim ulang sebelum {{ $batas }} dari halaman status.
@endif
@endif

<x-mail::button :url="$urlStatus">
Cek status pendaftaran
</x-mail::button>

Jangan teruskan email ini kepada orang lain.
</x-mail::message>
