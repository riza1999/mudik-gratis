<?php

namespace App\Enums;

/** Alasan standar penolakan dan cabut penerimaan; petugas boleh menambahkan teks bebas. */
enum AlasanPenolakan: string
{
    case KkTidakTerbaca = 'kk_tidak_terbaca';
    case DataTidakSesuaiKk = 'data_tidak_sesuai_kk';
    case NomorKkTidakSesuai = 'nomor_kk_tidak_sesuai';
    case DomisiliTidakSesuai = 'domisili_tidak_sesuai';
    case KuotaPenuh = 'kuota_penuh';
    case TidakJadiBerangkat = 'tidak_jadi_berangkat';
    case PendaftaranGanda = 'pendaftaran_ganda';
    case Lainnya = 'lainnya';

    /** Hanya ada saat mencabut penerimaan. */
    private const KHUSUS_CABUT = [self::TidakJadiBerangkat, self::PendaftaranGanda];

    public function label(): string
    {
        return match ($this) {
            self::KkTidakTerbaca => 'File KK tidak terbaca atau buram',
            self::DataTidakSesuaiKk => 'Nama atau NIK penumpang tidak sesuai KK',
            self::NomorKkTidakSesuai => 'Nomor KK tidak sesuai file KK',
            self::DomisiliTidakSesuai => 'Domisili pada KK tidak memenuhi ketentuan program',
            self::KuotaPenuh => 'Kuota rute penuh',
            self::TidakJadiBerangkat => 'Tidak jadi berangkat (atas permintaan keluarga)',
            self::PendaftaranGanda => 'Pendaftaran ganda',
            self::Lainnya => 'Lainnya',
        };
    }

    /** @return list<array{nilai: string, label: string}> */
    public static function pilihan(): array
    {
        return self::daftarPilihan(self::untukTolak());
    }

    /** @return list<array{nilai: string, label: string}> */
    public static function pilihanCabut(): array
    {
        return self::daftarPilihan(self::untukCabut());
    }

    /** @return list<self> alasan saat menolak pendaftaran menunggu */
    public static function untukTolak(): array
    {
        return array_values(array_filter(self::cases(), fn (self $a) => ! in_array($a, self::KHUSUS_CABUT, true)));
    }

    /** @return list<self> alasan saat mencabut penerimaan: kuota penuh tidak berlaku lagi */
    public static function untukCabut(): array
    {
        return array_values(array_filter(self::cases(), fn (self $a) => $a !== self::KuotaPenuh));
    }

    /**
     * @param  list<self>  $daftar
     * @return list<array{nilai: string, label: string}>
     */
    private static function daftarPilihan(array $daftar): array
    {
        return array_map(fn (self $a) => ['nilai' => $a->value, 'label' => $a->label()], $daftar);
    }

    /** @return string|null keterangan petugas kalau teks tersimpan memakai alasan ini, selain itu null */
    public function keteranganDari(string $teks): ?string
    {
        $awalan = $this->label().'.';

        return str_starts_with($teks, $awalan) ? trim(substr($teks, strlen($awalan))) : null;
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
