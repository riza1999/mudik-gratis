<?php

namespace App\Support;

use App\Models\Bis;
use App\Models\Program;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/** Manifest: daftar penumpang per bis, dengan NIK disamarkan sebagian. */
final class Manifest
{
    /**
     * @param  iterable<Bis>  $daftarBis
     * @return Collection<int, array{bis: Bis, penumpang: list<array{no: int, kode: string, nama: string, usia: int, balita: bool, nik: string}>}>
     */
    public static function untuk(Program $program, iterable $daftarBis): Collection
    {
        return collect($daftarBis)->values()->map(function (Bis $bis) use ($program) {
            $penumpang = [];
            foreach ($bis->perKeluarga($program) as $pendaftaran) {
                foreach ($pendaftaran->penumpang as $orang) {
                    $penumpang[] = [
                        'no' => count($penumpang) + 1,
                        'kode' => $pendaftaran->kode,
                        'nama' => $orang->nama,
                        'usia' => $orang->usiaBerlaku(),
                        'balita' => $orang->balita(),
                        'nik' => Samarkan::nik($orang->nik),
                    ];
                }
            }

            return ['bis' => $bis, 'penumpang' => $penumpang];
        });
    }

    /**
     * Menulis file .xlsx berisi satu baris per penumpang.
     *
     * @param  Collection<int, array{bis: Bis, penumpang: list<array{no: int, kode: string, nama: string, usia: int, balita: bool, nik: string}>}>  $manifest
     */
    public static function tulisExcel(Collection $manifest, string $tujuan): void
    {
        $writer = new Writer;
        $writer->openToFile($tujuan);
        $writer->addRow(Row::fromValues(['Bis', 'No', 'Kode pendaftaran', 'Nama penumpang', 'Usia', 'Balita', 'NIK']));
        foreach ($manifest as ['bis' => $bis, 'penumpang' => $penumpang]) {
            foreach ($penumpang as $p) {
                // Teks selalu sel string: Row::fromValues() menjadikan teks berawalan "=" rumus.
                $writer->addRow(new Row([
                    new Cell\StringCell($bis->nomor),
                    new Cell\NumericCell($p['no']),
                    new Cell\StringCell($p['kode']),
                    new Cell\StringCell($p['nama']),
                    new Cell\NumericCell($p['usia']),
                    new Cell\StringCell($p['balita'] ? 'Balita' : ''),
                    new Cell\StringCell($p['nik']),
                ]));
            }
        }
        $writer->close();
    }
}
