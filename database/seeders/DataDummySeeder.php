<?php

namespace Database\Seeders;

use App\Enums\AlasanPenolakan;
use App\Enums\Peran;
use App\Enums\StatusPendaftaran;
use App\Models\Bis;
use App\Models\Pendaftaran;
use App\Models\Program;
use App\Models\Rute;
use App\Models\User;
use App\Support\FileKk;
use App\Support\KodePendaftaran;
use App\Support\UsiaDariNik;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Data karangan untuk simulasi dev/staging. Semua nama, NIK, nomor KK, dan WhatsApp palsu.
 *
 *   php artisan migrate:fresh --seed --seeder=DataDummySeeder   (menghapus seluruh isi database)
 */
class DataDummySeeder extends Seeder
{
    private const KATA_SANDI = 'rahasia-lokal';

    private const DEPAN = ['Ahmad', 'Siti', 'Budi', 'Dewi', 'Rahmat', 'Norhayati', 'Yohanes', 'Maria', 'Hendra', 'Lestari', 'Yusuf', 'Kristina'];

    private const BELAKANG = ['Saputra', 'Rahmawati', 'Tambunan', 'Anggraini', 'Hidayat', 'Wulandari', 'Pratama', 'Nugraha', 'Safitri', 'Kurniawan', 'Maulana'];

    /** rute => [kapasitas tiap bis, jumlah pendaftaran] */
    private const RUTE = [
        'Pangkalan Bun' => [[30, 30], 24],
        'Sampit' => [[30, 30], 18],
        'Buntok' => [[15], 14], // sengaja sempit, supaya ada rute (hampir) penuh
        'Kuala Kurun' => [[30], 8], // tanpa antrean menunggu: draf pembagian bisa langsung dibuat
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DataDummySeeder tidak boleh dijalankan di produksi.');
        }
        if (Program::query()->exists()) {
            throw new RuntimeException('Database sudah berisi program. Pakai migrate:fresh kalau memang mau mengulang dari kosong.');
        }

        $this->akun();

        $program = Program::create([
            'nama' => 'Mudik Natal '.now()->year.' (Uji)',
            'buka_pada' => now()->subDays(5)->startOfDay(),
            'tutup_pada' => now()->addDays(10)->endOfDay(),
            'tanggal_berangkat' => now()->addDays(20)->toDateString(),
        ]);
        $program->forceFill(['diaktifkan_pada' => now()->subDays(5)])->save();

        $file = $this->fileKkContoh();
        $urut = 0;

        foreach (self::RUTE as $namaRute => [$bis, $jumlah]) {
            $rute = Rute::query()->where('nama', $namaRute)->firstOrFail();
            $program->rute()->attach($rute->id);
            foreach ($bis as $i => $kapasitas) {
                Bis::create([
                    'program_id' => $program->id,
                    'rute_id' => $rute->id,
                    'nomor' => strtoupper(substr($namaRute, 0, 1)).$rute->id.'-'.($i + 1),
                    'kapasitas' => $kapasitas,
                ]);
            }

            $sisa = array_sum($bis);
            for ($i = 0; $i < $jumlah; $i++) {
                $urut++;
                $sisa -= $this->pendaftaran($program, $rute, $urut, $i, $sisa, $file);
            }
        }

        unlink($file->getRealPath());
        $this->command?->info('Data dummy dibuat. Akun: uji-admin, uji-verifikator, uji-petugas. Kata sandi ada di DataDummySeeder.');
    }

    private function akun(): void
    {
        foreach ([
            ['uji-admin', 'Admin Uji', Peran::Admin],
            ['uji-verifikator', 'Verifikator Uji', Peran::Verifikator],
            ['uji-petugas', 'Petugas Uji', Peran::PetugasCheckin],
        ] as [$username, $nama, $peran]) {
            User::updateOrCreate(['username' => $username], ['name' => $nama, 'peran' => $peran, 'password' => self::KATA_SANDI]);
        }
    }

    /** @return int kursi yang terpakai pendaftaran diterima (0 untuk status lain) */
    private function pendaftaran(Program $program, Rute $rute, int $urut, int $i, int $sisa, UploadedFile $file): int
    {
        $penumpang = [];
        $banyak = 1 + $urut % 5;
        for ($p = 0; $p < $banyak; $p++) {
            // Penumpang terakhir keluarga besar adalah balita (usia 1), selain itu 5-54 tahun.
            $usia = $p === 3 ? 1 : 5 + ($urut * 7 + $p * 11) % 50;
            $lahir = $program->tanggal_berangkat->copy()->subYears($usia)->subDays(30);
            $hari = $lahir->day + (($urut + $p) % 2 ? 40 : 0); // tanggal + 40 = perempuan
            $nik = sprintf('627101%02d%s%04d', $hari, $lahir->format('my'), $urut * 10 + $p);

            $penumpang[] = [
                'nama' => $this->nama($urut + $p * 3),
                'nik' => $nik,
                'usia' => UsiaDariNik::hitung($nik, $program->tanggal_berangkat),
            ];
        }
        $kursi = count(array_filter($penumpang, fn (array $p) => $p['usia'] >= 2));

        $status = match (true) {
            $i % 6 === 5 => StatusPendaftaran::Ditolak,
            $i % 2 === 0 && $kursi <= $sisa => StatusPendaftaran::Diterima,
            $rute->nama === 'Kuala Kurun' => $kursi <= $sisa ? StatusPendaftaran::Diterima : StatusPendaftaran::Ditolak,
            default => StatusPendaftaran::Menunggu,
        };
        $diajukan = now()->subDays(4)->addMinutes($urut * 37);

        $pendaftaran = new Pendaftaran([
            'program_id' => $program->id,
            'rute_id' => $rute->id,
            'kode' => KodePendaftaran::baru(),
            'status' => $status,
            'nomor_kk' => sprintf('6271010000%06d', $urut),
            'nama_pendaftar' => $penumpang[0]['nama'],
            'nomor_whatsapp' => sprintf('628120000%04d', $urut),
            'email' => "pendaftar{$urut}@example.test",
            'lokasi_file_kk' => FileKk::simpan($file),
            'alasan_penolakan' => $status === StatusPendaftaran::Ditolak ? AlasanPenolakan::KkTidakTerbaca->teks(null) : null,
            'diajukan_pada' => $diajukan,
        ]);
        $pendaftaran->created_at = $diajukan;
        $pendaftaran->save();
        $pendaftaran->penumpang()->createMany($penumpang);

        return $status === StatusPendaftaran::Diterima ? $kursi : 0;
    }

    private function nama(int $n): string
    {
        return self::DEPAN[$n % count(self::DEPAN)].' '.self::BELAKANG[$n % count(self::BELAKANG)];
    }

    private function fileKkContoh(): UploadedFile
    {
        $gambar = imagecreatetruecolor(640, 400);
        imagefill($gambar, 0, 0, (int) imagecolorallocate($gambar, 255, 255, 255));
        imagestring($gambar, 5, 210, 190, 'CONTOH KK - DATA DUMMY', (int) imagecolorallocate($gambar, 0, 0, 0));

        $lokasi = (string) tempnam(sys_get_temp_dir(), 'kk');
        imagejpeg($gambar, $lokasi);

        return new UploadedFile($lokasi, 'kk.jpg', 'image/jpeg', null, true);
    }
}
