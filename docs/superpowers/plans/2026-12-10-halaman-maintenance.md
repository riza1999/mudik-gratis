# Halaman Maintenance Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** `php artisan down` menampilkan halaman maintenance Mudik Gratis.

**Architecture:** Satu Blade mandiri di `errors/503`, yang dipakai Laravel secara otomatis, juga oleh `--render`.

**Tech Stack:** Laravel 13, Blade, PHPUnit 12.

**Spec:** `docs/superpowers/specs/2026-12-10-halaman-maintenance-design.md`

## Global Constraints

- Tanpa Inertia, React, atau aset Vite. Bahasa Indonesia.

## Review Focus

- `down --render` dari CLI: logo tidak bergantung pada `APP_URL` (path `/img/logo-dishub.png`).

### Task 1: Halaman 503

**Files:**
- Create: `resources/views/errors/503.blade.php`
- Test: `tests/Feature/HalamanMaintenanceTest.php`
- Modify: `docs/deploy-vm-linux.md` (setiap `php artisan down`)

- [ ] Tulis tes: 503 berisi "Situs sedang dalam pemeliharaan", `src="/img/logo-dishub.png"`, tanpa `/build/` dan tanpa tautan WhatsApp; berlaku dengan dan tanpa `--render`.
- [ ] `php artisan test --filter=HalamanMaintenance` gagal.
- [ ] Buat view.
- [ ] Tes lulus.
- [ ] Ubah perintah di panduan deploy menjadi `php artisan down --render="errors::503"`.
