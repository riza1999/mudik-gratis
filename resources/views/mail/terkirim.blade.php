<x-mail::message>
# Halo Bapak/Ibu {{ $nama }},

{{ $kirimUlang ? 'Perbaikan pendaftaran Anda sudah kami terima.' : 'Pendaftaran Anda sudah kami terima.' }} Statusnya **Menunggu verifikasi**; pendaftaran ini belum memesan kursi.

**Program:** {{ $program }}<br>
**Rute:** Palangkaraya → {{ $rute }}<br>
**Kode pendaftaran:** {{ $kode }}

<x-mail::button :url="$urlStatus">
Cek status pendaftaran
</x-mail::button>

Simpan kode pendaftaran Anda. Jangan teruskan email ini kepada orang lain.
</x-mail::message>
