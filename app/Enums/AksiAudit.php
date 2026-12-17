<?php

namespace App\Enums;

/**
 * Aksi admin, verifikator, dan petugas check-in yang dicatat di log audit.
 * Aksi baru di tiket berikutnya ditambahkan di sini dan dicatat lewat App\Support\Audit::catat().
 */
enum AksiAudit: string
{
    case Login = 'login';
    case BuatProgram = 'buat_program';
    case UbahProgram = 'ubah_program';
    case HapusProgram = 'hapus_program';
    case AktifkanProgram = 'aktifkan_program';
    case TutupManual = 'tutup_manual';
    case BatalkanTutupManual = 'batalkan_tutup_manual';
    case TambahRute = 'tambah_rute';
    case UbahRute = 'ubah_rute';
    case HapusRute = 'hapus_rute';
    case TambahRuteProgram = 'tambah_rute_program';
    case TutupRute = 'tutup_rute';
    case BukaRute = 'buka_rute';
    case KeluarkanRuteProgram = 'keluarkan_rute_program';
    case UbahGrupWhatsapp = 'ubah_grup_whatsapp';
    case TambahBis = 'tambah_bis';
    case UbahBis = 'ubah_bis';
    case HapusBis = 'hapus_bis';
    case BuatAkun = 'buat_akun';
    case NonaktifkanAkun = 'nonaktifkan_akun';
    case AktifkanAkun = 'aktifkan_akun';
    case GantiKataSandi = 'ganti_kata_sandi';
    case UbahPeran = 'ubah_peran';
    case Terima = 'terima';
    case Tolak = 'tolak';
    case CabutPenerimaan = 'cabut_penerimaan';
    case KoreksiUsia = 'koreksi_usia';
    case BukaFileKk = 'buka_file_kk';
    case BuatPembagian = 'buat_pembagian';
    case PindahBis = 'pindah_bis';
    case UmumkanPembagian = 'umumkan_pembagian';
    case CheckIn = 'check_in';
    case UnduhManifest = 'unduh_manifest';
    case ArsipProgram = 'arsip_program';
    case AnonimkanData = 'anonimkan_data';
    case UbahNotifikasi = 'ubah_notifikasi';
    case UbahEmail = 'ubah_email';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Login',
            self::BuatProgram => 'Buat program',
            self::UbahProgram => 'Ubah program',
            self::HapusProgram => 'Hapus program',
            self::AktifkanProgram => 'Aktifkan program',
            self::TutupManual => 'Tutup manual',
            self::BatalkanTutupManual => 'Batalkan tutup manual',
            self::TambahRute => 'Tambah rute',
            self::UbahRute => 'Ubah rute',
            self::HapusRute => 'Hapus rute',
            self::TambahRuteProgram => 'Tambah rute program',
            self::TutupRute => 'Tutup rute',
            self::BukaRute => 'Buka rute',
            self::KeluarkanRuteProgram => 'Keluarkan rute program',
            self::UbahGrupWhatsapp => 'Ubah grup WhatsApp',
            self::TambahBis => 'Tambah bis',
            self::UbahBis => 'Ubah bis',
            self::HapusBis => 'Hapus bis',
            self::BuatAkun => 'Buat akun',
            self::NonaktifkanAkun => 'Nonaktifkan akun',
            self::AktifkanAkun => 'Aktifkan akun',
            self::GantiKataSandi => 'Ganti kata sandi',
            self::UbahPeran => 'Ubah peran',
            self::Terima => 'Terima pendaftaran',
            self::Tolak => 'Tolak pendaftaran',
            self::CabutPenerimaan => 'Cabut penerimaan',
            self::KoreksiUsia => 'Koreksi usia',
            self::BukaFileKk => 'Buka file KK',
            self::BuatPembagian => 'Buat pembagian',
            self::PindahBis => 'Pindah bis',
            self::UmumkanPembagian => 'Umumkan pembagian',
            self::CheckIn => 'Check-in',
            self::UnduhManifest => 'Unduh manifest',
            self::ArsipProgram => 'Arsipkan program',
            self::AnonimkanData => 'Anonimkan data',
            self::UbahNotifikasi => 'Ubah notifikasi email',
            self::UbahEmail => 'Ubah email pendaftar',
        };
    }
}
