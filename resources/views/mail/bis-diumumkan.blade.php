<x-mail::message>
# Halo Bapak/Ibu {{ $nama }},

Pembagian bis sudah diumumkan. Nomor bis Anda **{{ $nomorBis }}**.

**Program:** {{ $program }}<br>
**Rute:** Palangkaraya → {{ $rute }}<br>
**Berangkat:** {{ $tanggalBerangkat }}<br>
**Jumlah penumpang:** {{ $jumlahPenumpang }} orang<br>
**Kode pendaftaran:** {{ $kode }}

QR check-in ada di halaman status. Tunjukkan kepada petugas check-in di bis Anda.

<x-mail::button :url="$urlStatus">
Buka halaman status
</x-mail::button>

Jangan teruskan email ini kepada orang lain.
</x-mail::message>
