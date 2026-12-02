<?php

namespace App\Models;

use App\Enums\Peran;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Akun berlogin milik admin, verifikator, atau petugas check-in.
 *
 * @property Peran $peran
 * @property bool $aktif
 */
#[Fillable(['name', 'username', 'peran', 'aktif', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** Nama objek di log audit. */
    public function namaDiLog(): string
    {
        return "Akun {$this->username}";
    }

    /**
     * Aturan validasi untuk membuat akun baru (lewat halaman admin atau perintah admin:buat).
     *
     * @return array<string, list<string>>
     */
    public static function aturanAkunBaru(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'peran' => Peran::class,
            'aktif' => 'boolean',
            'password' => 'hashed',
        ];
    }
}
