<?php

namespace App\Enums;

/** Jenis Notifikasi email ke pendaftar. Nilainya juga nama view di resources/views/mail. */
enum JenisNotifikasi: string
{
    case Terkirim = 'terkirim';
}
