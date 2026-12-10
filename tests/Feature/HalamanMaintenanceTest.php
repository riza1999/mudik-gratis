<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class HalamanMaintenanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Status down disimpan di cache array, supaya tes tidak mematikan aplikasi lokal.
        config(['app.maintenance.driver' => 'cache', 'app.maintenance.store' => 'array']);
    }

    protected function tearDown(): void
    {
        $this->artisan('up');

        parent::tearDown();
    }

    #[TestWith([[]])]
    #[TestWith([['--render' => 'errors::503']])]
    public function test_halaman_maintenance_tampil_saat_down(array $opsi): void
    {
        $this->artisan('down', $opsi)->assertSuccessful();

        $this->get('/')
            ->assertStatus(503)
            ->assertSee('Situs sedang dalam pemeliharaan')
            ->assertDontSee('wa.me', false)
            ->assertSee('src="/img/logo-dishub.png"', false)
            ->assertDontSee('/build/', false);
    }
}
