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
        'Present' => ['label' => 'Hadir', 'kelas' => 'bg-success/15 text-success ring-success/30'],
        'Absent' => ['label' => 'Tidak Hadir', 'kelas' => 'bg-danger/15 text-danger ring-danger/30'],
        'Half Day' => ['label' => 'Setengah Hari', 'kelas' => 'bg-warning/15 text-warning-ink ring-warning/40'],
        'On Leave' => ['label' => 'Cuti', 'kelas' => 'bg-primary/10 text-primary ring-primary/30'],
        'Work From Home' => ['label' => 'Kerja dari Rumah', 'kelas' => 'bg-g-blue/15 text-primary ring-g-blue/40'],
        'Holiday' => ['label' => 'Hari Libur', 'kelas' => 'bg-hover text-dim ring-edge'],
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

        $data = $this->erp()->getResource('Attendance', $filter, self::FIELD, $batas, 0, 'attendance_date asc');

        // Khusus gacima: jam masuk/pulang dilengkapi dari Employee Checkin (no-op di server lain).
        return app(JamAbsensiService::class)->lengkapi($data);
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

    /**
     * Seluruh kehadiran pada rentang tanggal untuk kalender, dibaca halaman demi
     * halaman agar rentang panjang / banyak karyawan tidak terpotong.
     */
    public function periode(Carbon $dari, Carbon $sampai, ?string $employeeId = null): array
    {
        $filter = [['attendance_date', 'between', [$dari->toDateString(), $sampai->toDateString()]]];

        if ($employeeId) {
            $filter[] = ['employee', '=', $employeeId];
        }

        $hasil = [];
        $mulai = 0;
        $ukuran = 500;

        do {
            $halaman = $this->erp()->getResource('Attendance', $filter, self::FIELD, $ukuran, $mulai, 'attendance_date asc, name asc');
            $hasil = array_merge($hasil, $halaman);
            $mulai += $ukuran;
        } while (count($halaman) === $ukuran && $mulai < 20000);

        // Khusus gacima: jam masuk/pulang dilengkapi dari Employee Checkin (no-op di server lain).
        return app(JamAbsensiService::class)->lengkapi($hasil);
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

    /**
     * Ringkasan status kehadiran dari awal bulan berjalan sampai hari ini,
     * untuk donut ringkasan pada Dashboard HR.
     */
    public function ringkasanBulanIni(?string $employeeId = null): array
    {
        $dari = now()->startOfMonth();
        $data = collect($this->rentang($dari, now(), $employeeId));

        return [
            'periode' => now()->translatedFormat('F Y'),
            'hadir' => $data->whereIn('status', ['Present', 'Work From Home'])->count(),
            'setengah_hari' => $data->where('status', 'Half Day')->count(),
            'cuti' => $data->where('status', 'On Leave')->count(),
            'absen' => $data->where('status', 'Absent')->count(),
        ];
    }

    /** Label bahasa Indonesia untuk sebuah status. */
    public static function label(?string $status): string
    {
        return self::WARNA[$status]['label'] ?? ($status ?: 'Tidak Ada Data');
    }

    /** Kelas warna untuk sebuah status. */
    public static function kelas(?string $status): string
    {
        return self::WARNA[$status]['kelas'] ?? 'bg-surface-2 text-dim ring-edge';
    }
}
