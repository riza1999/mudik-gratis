# 0003: Log audit hanya-tambah lewat satu pintu

## Status

Diterima, 2026-12-02.

## Konteks

Setiap aksi admin dan verifikator harus bisa dipertanggungjawabkan (siapa, kapan, apa, objek, ringkasan perubahan), dan catatannya tidak boleh bisa diubah atau dihapus dari aplikasi. Tiket berikutnya akan menambah aksi baru (pembagian bis, umumkan, check-in, arsip).

## Keputusan

- Semua catatan ditulis lewat `App\Support\Audit::catat(AksiAudit, objek, ringkasan)`. Aksi baru ditambahkan sebagai case di `App\Enums\AksiAudit` beserta labelnya, lalu dicatat di tempat aksi itu berhasil (bukan saat gagal).
- Tabel `log_audit` hanya ditambah. Model `LogAudit` melempar galat saat diubah atau dihapus, dan tidak ada rute untuk itu. Penjaga ini ada di aplikasi, bukan di database: query builder (`LogAudit::query()->delete()`, `DB::table`) melewatinya, jadi kode aplikasi tidak boleh memakainya untuk tabel ini.
- Objek ditulis sebagai teks yang tetap terbaca walau datanya berubah, mis. `Pendaftaran K7M2QX9P`, `Bis S-01 (Sampit, Mudik Gratis Lebaran 2027)`, `Akun budi`.
- Aksi dan catatannya disimpan dalam satu transaksi. Aksi yang tidak mengubah apa-apa tidak dicatat.
- Log tidak memuat nama, NIK, nomor KK, nomor WhatsApp, email, atau kata sandi, karena log tidak ikut dianonimkan saat retensi 90 hari. Penumpang disebut menurut urutannya. Untuk penolakan hanya label alasan standar yang dicatat, tanpa keterangan bebas verifikator. Ringkasan perubahan (`Audit::perubahan`) hanya memuat kolom yang disebut pemanggil, dengan label istilah domain.
- Login semua peran ikut dicatat, termasuk petugas check-in.

## Konsekuensi

- Membuka file KK ikut dicatat setiap kali, termasuk saat dimuat di halaman verifikasi.
- Pengguna tidak pernah dihapus (hanya dinonaktifkan), jadi `user_id` di log selalu bisa ditelusuri.
