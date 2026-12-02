<?php

namespace App\Models;

use App\Enums\AksiAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Satu catatan log audit. Hanya bisa ditambah: mengubah atau menghapus catatan dari aplikasi
 * dilarang di sini, dan tidak ada halaman atau rute untuk itu.
 *
 * @property int|null $user_id
 * @property AksiAudit $aksi
 * @property string $objek
 * @property string|null $ringkasan
 * @property Carbon $dicatat_pada
 * @property-read User|null $pengguna
 */
class LogAudit extends Model
{
    protected $table = 'log_audit';

    public $timestamps = false;

    protected $fillable = ['user_id', 'aksi', 'objek', 'ringkasan', 'dicatat_pada'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Log audit tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Log audit tidak boleh dihapus.'));
    }

    /** @return BelongsTo<User, $this> */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['aksi' => AksiAudit::class, 'dicatat_pada' => 'datetime'];
    }
}
