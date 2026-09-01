<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Master karyawan dari mesin absensi (tabel USERINFO ZKTeco). */
class FingerprintEmployee extends Model
{
    protected $fillable = ['machine_userid', 'badge_number', 'name', 'privilege', 'user_id'];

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
