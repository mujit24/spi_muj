<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Spi\Unit;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['username', 'nik', 'name', 'email', 'password', 'role', 'unit_code', 'bagian', 'peran_unit', 'status_akun', 'wajib_ganti_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /** Unit (divisi/anak perusahaan) untuk akun auditee. */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_code', 'code');
    }

    /** Peran di unit untuk akun auditee: USER mengisi tindak lanjut, ADMIN menyetujui sebelum diteruskan ke SPI. */
    public const PERAN_UNIT = ['USER' => 'User (pengisi tindak lanjut)', 'ADMIN' => 'Admin (approval tindak lanjut)'];

    public const STATUS_AKUN = ['MENUNGGU' => 'Menunggu verifikasi SPI', 'AKTIF' => 'Aktif', 'DITOLAK' => 'Ditolak'];

    public function adminUnit(): bool
    {
        return $this->role === 'AUDITEE' && $this->peran_unit === 'ADMIN';
    }

    /** Unit ini punya admin aktif? Bila tidak, tindak lanjut dari user langsung ke SPI. */
    public static function adaAdminAktif(?string $unit): bool
    {
        return $unit && static::query()->where('role', 'AUDITEE')->where('unit_code', $unit)
            ->where('peran_unit', 'ADMIN')->where('status_akun', 'AKTIF')->exists();
    }

    /** Slot peran (USER/ADMIN) di unit sudah terisi akun yang aktif / menunggu verifikasi? */
    public static function slotTerisi(string $unit, string $peran, ?int $kecuali = null): bool
    {
        return static::query()->where('role', 'AUDITEE')->where('unit_code', $unit)->where('peran_unit', $peran)
            ->whereIn('status_akun', ['MENUNGGU', 'AKTIF'])->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists();
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(self::class, 'diverifikasi_oleh');
    }

    protected function casts(): array
    {
        return [
            'diverifikasi_at' => 'datetime',
            'wajib_ganti_password' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
