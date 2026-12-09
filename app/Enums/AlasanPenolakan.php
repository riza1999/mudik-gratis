<?php

namespace App\Enums;

/** Alasan standar penolakan; verifikator boleh menambahkan teks bebas. */
enum AlasanPenolakan: string
{
    case KkTidakTerbaca = 'kk_tidak_terbaca';
    case DataTidakSesuaiKk = 'data_tidak_sesuai_kk';
    case NomorKkTidakSesuai = 'nomor_kk_tidak_sesuai';
    case DomisiliTidakSesuai = 'domisili_tidak_sesuai';
    case KuotaPenuh = 'kuota_penuh';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::KkTidakTerbaca => 'File KK tidak terbaca atau buram',
            self::DataTidakSesuaiKk => 'Nama atau NIK penumpang tidak sesuai KK',
            self::NomorKkTidakSesuai => 'Nomor KK tidak sesuai file KK',
            self::DomisiliTidakSesuai => 'Domisili pada KK tidak memenuhi ketentuan program',
            self::KuotaPenuh => 'Kuota rute penuh',
            self::Lainnya => 'Lainnya',
        };
    }

    /** @return list<array{nilai: string, label: string}> */
    public static function pilihan(): array
    {
        return array_map(fn (self $a) => ['nilai' => $a->value, 'label' => $a->label()], self::cases());
    }

    /** Teks untuk log audit: label saja, karena keterangan bebas bisa berisi data pribadi. */
    public function teksLog(?string $keterangan): string
    {
        return trim((string) $keterangan) === '' ? $this->label() : $this->label().' (dengan keterangan)';
    }

    /** Teks yang ditampilkan ke pendaftar: label alasan standar ditambah keterangan verifikator. */
    public function teks(?string $keterangan): string
    {
        $keterangan = trim((string) $keterangan);

        return match (true) {
            $this === self::Lainnya => $keterangan,
            $keterangan === '' => $this->label().'.',
            default => $this->label().'. '.$keterangan,
        };
    }
}
