# 0005: Tampilan memakai Inertia, React, dan shadcn/ui

## Status

Diterima, 2026-12-03. Menggantikan bagian "tampilan Blade tanpa langkah build JavaScript" di [ADR 0001](0001-laravel-dan-mysql.md); keputusan lain di sana tetap berlaku.

## Konteks

UI/UX diperbarui agar lebih mudah dan nyaman dipakai, termasuk susunan halaman, dengan warna Perhubungan. Alternatif yang dipertimbangkan: CSS biasa di Blade, dan Livewire dengan Flux UI.

## Keputusan

- Tampilan dibangun dengan **Inertia, React, TypeScript, Tailwind, dan shadcn/ui**, tanpa SSR.
- Dipasang ke proyek yang ada, meniru layout React starter kit. Starter kit-nya sendiri tidak dipakai, supaya login berbasis username, peran, dan log audit tetap.
- Route, controller, validasi, dan batas pengiriman tetap di Laravel.
- Aset dibangun dengan `npm run build` saat deploy atau di CI; server produksi tidak menjalankan Node.
- Dipindahkan bertahap (publik, lalu check-in dan verifikator, lalu admin); halaman Blade dan React hidup berdampingan selama peralihan. PDF manifest tetap Blade.
- Hanya mode terang.

## Konsekuensi

- Proyek butuh Node untuk pengembangan dan build.
- Semua data yang dikirim ke halaman bisa dibaca di browser: controller hanya mengirim kolom yang perlu, dan NIK, nomor KK, serta nomor WhatsApp disamarkan di server seperti yang ditampilkan sekarang. Ini dijaga dengan tes.
- Tes yang memeriksa HTML diganti dengan `assertInertia`. Teks dan perilaku di layar tidak lagi tercakup tes otomatis dan diperiksa manual di browser.
