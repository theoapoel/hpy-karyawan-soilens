<?php

namespace App\Services\Erp;

use Illuminate\Support\Carbon;

/**
 * Rekap kehadiran (Attendance) pada ERP HPY.
 */
class AttendanceService
{
    public const FIELD = [
        'name', 'employee', 'employee_name', 'attendance_date', 'status',
        'working_hours', 'in_time', 'out_time', 'late_entry', 'early_exit', 'department',
    ];

    /** Warna penanda status pada kalender. */
    public const WARNA = [
        'Present' => ['label' => 'Hadir', 'kelas' => 'bg-success/15 text-emerald-700 ring-success/30'],
        'Absent' => ['label' => 'Tidak Hadir', 'kelas' => 'bg-danger/15 text-red-700 ring-danger/30'],
        'Half Day' => ['label' => 'Setengah Hari', 'kelas' => 'bg-warning/20 text-amber-700 ring-warning/40'],
        'On Leave' => ['label' => 'Cuti', 'kelas' => 'bg-secondary/15 text-sky-700 ring-secondary/30'],
        'Work From Home' => ['label' => 'Kerja dari Rumah', 'kelas' => 'bg-primary/10 text-primary ring-primary/25'],
        'Holiday' => ['label' => 'Hari Libur', 'kelas' => 'bg-slate-100 text-slate-500 ring-slate-200'],
    ];

    public function __construct(protected ErpAuthService $auth) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /** Kehadiran satu bulan penuh. */
    public function bulanan(int $tahun, int $bulan, ?string $employeeId = null, int $batas = 500): array
    {
        $awal = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $filter = [['attendance_date', 'between', [$awal->toDateString(), $akhir->toDateString()]]];

        if ($employeeId) {
            $filter[] = ['employee', '=', $employeeId];
        }

        return $this->erp()->getResource('Attendance', $filter, self::FIELD, $batas, 0, 'attendance_date asc');
    }

    /** Kehadiran pada rentang tanggal bebas. */
    public function rentang(Carbon $dari, Carbon $sampai, ?string $employeeId = null, int $batas = 1000): array
    {
        $filter = [['attendance_date', 'between', [$dari->toDateString(), $sampai->toDateString()]]];

        if ($employeeId) {
            $filter[] = ['employee', '=', $employeeId];
        }

        return $this->erp()->getResource('Attendance', $filter, self::FIELD, $batas, 0, 'attendance_date asc');
    }

    /** Jumlah kehadiran per status pada satu tanggal. */
    public function ringkasanHarian(Carbon $tanggal): array
    {
        $data = $this->erp()->getResource(
            'Attendance',
            [['attendance_date', '=', $tanggal->toDateString()]],
            ['name', 'status', 'employee'],
            1000,
        );

        return collect($data)->groupBy('status')->map->count()->all();
    }

    /** Rekap 7 hari terakhir untuk grafik dashboard. */
    public function tujuhHariTerakhir(?string $employeeId = null): array
    {
        $dari = now()->subDays(6)->startOfDay();
        $data = collect($this->rentang($dari, now(), $employeeId));

        $hasil = [];

        for ($i = 0; $i < 7; $i++) {
            $tanggal = $dari->copy()->addDays($i);
            $harian = $data->where('attendance_date', $tanggal->toDateString());

            $hasil[] = [
                'tanggal' => $tanggal->toDateString(),
                'label' => $tanggal->translatedFormat('D, d M'),
                'hadir' => $harian->whereIn('status', ['Present', 'Work From Home'])->count(),
                'cuti' => $harian->where('status', 'On Leave')->count(),
                'absen' => $harian->where('status', 'Absent')->count(),
                'setengah_hari' => $harian->where('status', 'Half Day')->count(),
            ];
        }

        return $hasil;
    }

    /** Label bahasa Indonesia untuk sebuah status. */
    public static function label(?string $status): string
    {
        return self::WARNA[$status]['label'] ?? ($status ?: 'Tidak Ada Data');
    }

    /** Kelas warna untuk sebuah status. */
    public static function kelas(?string $status): string
    {
        return self::WARNA[$status]['kelas'] ?? 'bg-slate-50 text-slate-400 ring-slate-200';
    }
}
