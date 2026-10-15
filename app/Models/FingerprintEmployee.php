<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master karyawan dari mesin absensi (PIN mesin → nama panggilan).
 * Kolom erp_employee memetakan PIN ke Employee ERP HPY.
 */
class FingerprintEmployee extends Model
{
    protected $fillable = [
        'machine_userid', 'badge_number', 'name', 'privilege', 'user_id',
        'erp_employee', 'erp_employee_name', 'keterangan', 'aktif', 'machine_sn',
    ];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function scopeBelumDipetakan(Builder $query): Builder
    {
        return $query->whereNull('erp_employee');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'machine_userid', 'machine_userid');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'machine_userid', 'machine_userid');
    }
}
