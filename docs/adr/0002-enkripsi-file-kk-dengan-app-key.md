# 0002: Enkripsi file KK dengan APP_KEY

## Status

Diterima, 2026-12-02.

## Konteks

File KK berisi data pribadi seluruh anggota keluarga. Spec meminta file disimpan terenkripsi di luar folder publik dan hanya disajikan lewat endpoint yang memeriksa sesi admin atau verifikator.

## Keputusan

- Isi file dienkripsi dengan `Crypt::encryptString()` Laravel (AES-256-CBC + MAC, kunci `APP_KEY`) lalu disimpan di disk `kk`, tidak pernah disajikan langsung.
- Di produksi disk `kk` adalah bucket S3 (`KK_DRIVER=s3`, diputuskan 2026-12-04). Di pengembangan boleh disk lokal (`storage/app/kk`). Enkripsi di aplikasi tetap dipakai, jadi isi bucket tidak terbaca tanpa `APP_KEY`.
- Nama file di disk adalah UUID tanpa ekstensi; nama asli tidak disimpan.
- Tipe file tidak disimpan; saat disajikan nanti, tipe dikenali dari isi yang sudah didekripsi.

## Konsekuensi

- Kehilangan `APP_KEY` berarti semua file KK tidak bisa dibuka. `APP_KEY` produksi harus dicadangkan di tempat aman yang terpisah dari server.
- Mengganti `APP_KEY` wajib menaruh kunci lama di `APP_PREVIOUS_KEYS`, kalau tidak file lama tidak bisa dibuka.
- Bucket harus privat dan **tanpa versioning**: dengan versioning (atau salinan cadangan/replikasi), file KK yang dihapus saat arsip atau anonimisasi masih tersimpan.
- Satu file 5 MB dienkripsi di memori (sekitar 7 MB setelah base64). Wajar untuk skala kurang dari seribu pendaftaran.
