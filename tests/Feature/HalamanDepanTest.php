<?php

namespace Tests\Feature;

use Tests\TestCase;

class HalamanDepanTest extends TestCase
{
    public function test_halaman_depan_bisa_dibuka_tanpa_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Mudik Gratis');
    }
}
