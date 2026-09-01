<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rekap absensi harian: tap pertama = masuk, tap terakhir = pulang. */
class Attendance extends Model
{
    protected $fillable = ['machine_userid', 'work_date', 'check_in', 'check_out', 'tap_count'];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in' => 'datetime',
            'check_out' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(FingerprintEmployee::class, 'machine_userid', 'machine_userid');
    }
}
