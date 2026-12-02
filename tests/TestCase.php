<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

/**
 * Dasar semua tes.
 *
 * - Database uji: SQLite di memori, dibuat ulang per tes (RefreshDatabase).
 * - Penyimpanan file palsu: disk `kk` diganti disk sementara (Storage::fake).
 * - Jam palsu: atur dengan $this->travelTo(...) atau $this->travel(...);
 *   kode aplikasi selalu membaca jam lewat now().
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('kk');
    }
}
