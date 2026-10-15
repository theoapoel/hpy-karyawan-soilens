<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rekap absensi harian: tap pertama = masuk, tap terakhir = pulang. */
class Attendance extends Model
{
    protected $fillable = ['machine_userid', 'work_date', 'check_in', 'check_out', 'tap_count', 'erp_attendance', 'erp_absensi_in', 'erp_absensi_out', 'erp_checkin_in', 'erp_checkin_out', 'erp_dikirim_pada'];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in' => 'datetime',
            'check_out' => 'datetime',
            'erp_dikirim_pada' => 'datetime',
        ];
    }

    public function scopeBelumDikirim(Builder $query): Builder
    {
        return $query->whereNull('erp_attendance');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(FingerprintEmployee::class, 'machine_userid', 'machine_userid');
    }
}
