<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Log tap mentah dari mesin absensi (tabel CHECKINOUT ZKTeco). */
class AttendanceLog extends Model
{
    protected $fillable = ['machine_userid', 'check_time', 'check_type', 'sensor_id', 'machine_sn'];

    protected function casts(): array
    {
        return ['check_time' => 'datetime'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(FingerprintEmployee::class, 'machine_userid', 'machine_userid');
    }
}
