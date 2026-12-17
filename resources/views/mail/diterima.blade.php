<x-mail::message>
# Halo Bapak/Ibu {{ $nama }},

Selamat, pendaftaran Anda **DITERIMA**.

**Program:** {{ $program }}<br>
**Rute:** Palangkaraya → {{ $rute }}<br>
**Berangkat:** {{ $tanggalBerangkat }}<br>
**Jumlah penumpang:** {{ $jumlahPenumpang }} orang<br>
**Kode pendaftaran:** {{ $kode }}

Nomor bis dan QR check-in akan tampil di halaman status setelah pembagian bis diumumkan.

<x-mail::button :url="$urlStatus">
Cek status pendaftaran
</x-mail::button>

@if ($grup)
Gabung grup WhatsApp rute Anda:

<x-mail::button :url="$grup" color="success">
Gabung grup WhatsApp
</x-mail::button>

@endif
Jangan teruskan email ini kepada orang lain.
</x-mail::message>
