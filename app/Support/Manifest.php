<?php

namespace App\Support;

use App\Models\Bis;
use App\Models\Pendaftaran;
use App\Models\Program;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Manifest: daftar penumpang per bis, dengan NIK disamarkan sebagian. Sebelum pembagian diumumkan
 * isinya dari draf dan bertanda "sementara".
 */
final class Manifest
{
    /**
     * @param  iterable<Bis>  $daftarBis
     * @param  iterable<Pendaftaran>  $tanpaBis  dicantumkan sebagai kelompok terakhir dengan bis null
     * @return Collection<int, array{bis: Bis|null, penumpang: list<array{no: int, kode: string, nama: string, usia: int, balita: bool, nik: string, whatsapp: string}>}>
     */
    public static function untuk(Program $program, iterable $daftarBis, iterable $tanpaBis = []): Collection
    {
        $manifest = [];
        foreach ($daftarBis as $bis) {
            $manifest[] = ['bis' => $bis, 'penumpang' => self::penumpang($bis->perKeluarga($program))];
        }
        if ($lain = self::penumpang($tanpaBis)) {
            $manifest[] = ['bis' => null, 'penumpang' => $lain];
        }

        return collect($manifest);
    }

    /**
     * @param  iterable<Pendaftaran>  $daftar
     * @return list<array{no: int, kode: string, nama: string, usia: int, balita: bool, nik: string, whatsapp: string}>
     */
    private static function penumpang(iterable $daftar): array
    {
        $penumpang = [];
        foreach ($daftar as $pendaftaran) {
            foreach ($pendaftaran->penumpang as $orang) {
                $penumpang[] = [
                    'no' => count($penumpang) + 1,
                    'kode' => $pendaftaran->kode,
                    'nama' => $orang->nama,
                    'usia' => $orang->usiaBerlaku(),
                    'balita' => $orang->balita(),
                    'nik' => Samarkan::nik($orang->nik),
                    // Nomor pendaftar (satu per KK), diulang di tiap baris keluarganya.
                    'whatsapp' => $pendaftaran->nomorWhatsappLokal(),
                ];
            }
        }

        return $penumpang;
    }

    /**
     * Menulis file .xlsx berisi satu baris per penumpang.
     *
     * @param  Collection<int, array{bis: Bis|null, penumpang: list<array{no: int, kode: string, nama: string, usia: int, balita: bool, nik: string, whatsapp: string}>}>  $manifest
     */
    public static function tulisExcel(Collection $manifest, string $tujuan, ?string $tanda = null): void
    {
        $writer = new Writer;
        $writer->openToFile($tujuan);
        if ($tanda) {
            $writer->addRow(Row::fromValues([$tanda]));
        }
        $writer->addRow(Row::fromValues(['Bis', 'No', 'Kode pendaftaran', 'Nama penumpang', 'Usia', 'Balita', 'NIK', 'WhatsApp']));
        foreach ($manifest as ['bis' => $bis, 'penumpang' => $penumpang]) {
            foreach ($penumpang as $p) {
                // Teks selalu sel string: Row::fromValues() menjadikan teks berawalan "=" rumus.
                $writer->addRow(new Row([
                    new Cell\StringCell($bis->nomor ?? 'Belum punya bis'),
                    new Cell\NumericCell($p['no']),
                    new Cell\StringCell($p['kode']),
                    new Cell\StringCell($p['nama']),
                    new Cell\NumericCell($p['usia']),
                    new Cell\StringCell($p['balita'] ? 'Balita' : ''),
                    new Cell\StringCell($p['nik']),
                    new Cell\StringCell($p['whatsapp']),
                ]));
            }
        }
        $writer->close();
    }
}
