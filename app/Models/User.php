<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Pemetaan lokal pengguna ERP HPY.
 *
 * Kata sandi tidak pernah disimpan di portal; autentikasi dilakukan
 * sepenuhnya oleh server ERP HPY.
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'full_name',
        'email',
        'employee_id',
        'employee_name',
        'role',
        'erp_roles',
        'company',
        'department',
        'designation',
        'avatar_url',
        'last_login_at',
        'erp_sid_cached_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'erp_sid_cached_at' => 'datetime',
            'erp_roles' => 'array',
            'password' => 'hashed',
        ];
    }

    /* ---------------------------------------------------------------------
     | Peran
     |-------------------------------------------------------------------- */

    /** Akun super ERP HPY (login "Administrator"); satu-satunya yang boleh mengatur menu portal. */
    public function isAdministrator(): bool
    {
        return strcasecmp((string) $this->email, 'Administrator') === 0;
    }

    public function isHrManager(): bool
    {
        return $this->role === 'hr_manager';
    }

    public function isHrUser(): bool
    {
        return $this->role === 'hr_user';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    /** Boleh melihat data seluruh karyawan, bukan hanya miliknya sendiri. */
    public function bolehLihatSemua(): bool
    {
        return in_array($this->role, ['hr_manager', 'hr_user'], true);
    }

    /** Boleh menyetujui atau menolak pengajuan cuti. */
    public function bolehMenyetujui(): bool
    {
        return $this->isHrManager();
    }

    /** Label peran untuk ditampilkan di antarmuka. */
    public function labelPeran(): string
    {
        return match ($this->role) {
            'hr_manager' => 'Manajer HR',
            'hr_user' => 'Staf HR',
            default => 'Karyawan',
        };
    }

    /** Nama tampilan terbaik yang tersedia. */
    public function namaTampilan(): string
    {
        return $this->full_name ?: ($this->employee_name ?: ($this->name ?: $this->email));
    }

    /** Inisial untuk avatar teks. */
    public function inisial(): string
    {
        $bagian = preg_split('/\s+/', trim($this->namaTampilan()));

        return strtoupper(mb_substr($bagian[0] ?? 'P', 0, 1).mb_substr($bagian[1] ?? '', 0, 1));
    }

    /** Pengguna sudah terhubung ke data karyawan di ERP HPY. */
    public function punyaDataKaryawan(): bool
    {
        return filled($this->employee_id);
    }
}
