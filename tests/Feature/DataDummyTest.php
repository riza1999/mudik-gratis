<?php

namespace Tests\Feature;

use App\Enums\StatusPendaftaran;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use App\Models\User;
use App\Support\FileKk;
use Database\Seeders\DataDummySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataDummyTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_dummy_mematuhi_aturan_kuota_dan_file_kk_bisa_dibuka(): void
    {
        Storage::fake('kk');

        $this->seed(DataDummySeeder::class);

        $program = Program::aktif();
        $this->assertNotNull($program);
        $this->assertSame(3, User::count());

        foreach (Rute::semua($program) as $rute) {
            $this->assertGreaterThanOrEqual($rute->kursiTerpakai(), $rute->kuota(), $rute->nama);
        }
        foreach (StatusPendaftaran::cases() as $status) {
            $this->assertTrue(Pendaftaran::where('status', $status)->exists(), $status->value);
        }
        $this->assertStringStartsWith("\xFF\xD8", FileKk::baca((string) Pendaftaran::firstOrFail()->lokasi_file_kk));
    }

    public function test_data_dummy_ditolak_di_produksi(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(\RuntimeException::class);

        (new DataDummySeeder)->run();
    }
}
