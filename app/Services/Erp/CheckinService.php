<?php

namespace App\Services\Erp;

use Illuminate\Support\Carbon;

/**
 * Pencatatan absensi masuk dan pulang (Employee Checkin) pada ERP HPY.
 */
class CheckinService
{
    public const FIELD = [
        'name', 'employee', 'employee_name', 'log_type', 'time', 'device_id', 'attendance',
    ];

    public function __construct(
        protected ErpAuthService $auth,
        protected PetaLiburService $petaLibur,
    ) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /**
     * Catat absensi.
     *
     * @param  string  $jenis  IN untuk masuk, OUT untuk pulang
     */
    public function catat(string $employeeId, string $jenis, ?float $lintang = null, ?float $bujur = null): array
    {
        $data = [
            'employee' => $employeeId,
            'log_type' => strtoupper($jenis) === 'OUT' ? 'OUT' : 'IN',
            'time' => now()->format('Y-m-d H:i:s'),
        ];

        if ($lintang !== null && $bujur !== null) {
            // Titik lokasi disimpan pada kolom perangkat sekaligus kolom koordinat
            // agar tetap terbaca walau salah satu kolom tidak tersedia di server.
            $data['device_id'] = 'WEB '.number_format($lintang, 6, '.', '').','.number_format($bujur, 6, '.', '');
            $data['geo_latitude'] = $lintang;
            $data['geo_longitude'] = $bujur;
        } else {
            $data['device_id'] = 'WEB';
        }

        return $this->erp()->createDocument('Employee Checkin', $data);
    }

    /** Riwayat absensi pada rentang tanggal tertentu. */
    public function riwayat(string $employeeId, Carbon $dari, Carbon $sampai, int $batas = 100): array
    {
        return $this->erp()->getResource(
            'Employee Checkin',
            [
                ['employee', '=', $employeeId],
                ['time', 'between', [$dari->startOfDay()->format('Y-m-d H:i:s'), $sampai->endOfDay()->format('Y-m-d H:i:s')]],
            ],
            self::FIELD,
            $batas,
            0,
            'time desc',
        );
    }

    /** Absensi hari ini milik seorang karyawan. */
    public function hariIni(string $employeeId): array
    {
        return $this->riwayat($employeeId, now()->startOfDay(), now()->endOfDay(), 50);
    }

    /** Absensi sepanjang minggu berjalan. */
    public function mingguIni(string $employeeId): array
    {
        return $this->riwayat($employeeId, now()->startOfWeek(), now()->endOfWeek(), 200);
    }

    /**
     * Status absensi terakhir hari ini: 'masuk', 'pulang', atau null bila belum ada.
     */
    public function statusTerakhir(string $employeeId): ?string
    {
        $hariIni = $this->hariIni($employeeId);

        if (! $hariIni) {
            return null;
        }

        return strtoupper($hariIni[0]['log_type'] ?? '') === 'OUT' ? 'pulang' : 'masuk';
    }

    /** Jumlah karyawan yang sudah absen masuk pada suatu tanggal (default hari ini). */
    public function jumlahHadirHariIni(?Carbon $tanggal = null): int
    {
        $tanggal ??= now();

        $data = $this->erp()->getResource(
            'Employee Checkin',
            [
                ['log_type', '=', 'IN'],
                ['time', 'between', [$tanggal->copy()->startOfDay()->format('Y-m-d H:i:s'), $tanggal->copy()->endOfDay()->format('Y-m-d H:i:s')]],
            ],
            ['employee'],
            1000,
        );

        return collect($data)->pluck('employee')->unique()->count();
    }

    /**
     * Karyawan aktif yang belum absen masuk pada suatu tanggal (default hari ini).
     * Karyawan yang libur menurut Holiday List-nya atau sedang cuti disetujui
     * dikecualikan dari daftar dan hanya dihitung jumlahnya.
     *
     * @return array{daftar: array, aktif: int, sudah: int, libur: int, cuti: int}
     */
    public function belumAbsenMasuk(?Carbon $tanggal = null): array
    {
        $tanggal ??= now();
        $hari = $tanggal->toDateString();

        $aktif = $this->erp()->getResource(
            'Employee',
            [['status', '=', 'Active']],
            ['name', 'employee_name', 'department', 'designation', 'image', 'holiday_list', 'company'],
            1000,
            0,
            'employee_name asc',
        );

        $sudah = collect($this->erp()->getResource(
            'Employee Checkin',
            [
                ['log_type', '=', 'IN'],
                ['time', 'between', [$tanggal->copy()->startOfDay()->format('Y-m-d H:i:s'), $tanggal->copy()->endOfDay()->format('Y-m-d H:i:s')]],
            ],
            ['employee'],
            1000,
        ))->pluck('employee')->unique()->flip();

        // Filter sama dengan LeaveService::jumlahCutiPada agar angkanya konsisten dengan kartu "Cuti Hari Ini".
        $cuti = collect($this->erp()->getResource(
            'Leave Application',
            [['status', '=', 'Approved'], ['from_date', '<=', $hari], ['to_date', '>=', $hari]],
            ['employee'],
            1000,
        ))->pluck('employee')->unique()->flip();

        $peta = $this->petaLibur->tahun($tanggal->year);
        $daftar = [];
        $jumlahLibur = 0;
        $jumlahCuti = 0;

        foreach ($aktif as $k) {
            if (isset($sudah[$k['name']])) {
                continue;
            }

            if ($this->petaLibur->libur($peta, $k['holiday_list'] ?? null, $k['company'] ?? null, $hari)) {
                $jumlahLibur++;

                continue;
            }

            if (isset($cuti[$k['name']])) {
                $jumlahCuti++;

                continue;
            }

            $daftar[] = [
                'id' => $k['name'],
                'nama' => $k['employee_name'] ?: $k['name'],
                'departemen' => $k['department'] ?: null,
                'jabatan' => $k['designation'] ?: null,
                'foto' => $k['image'] ?: null,
            ];
        }

        return [
            'daftar' => $daftar,
            'aktif' => count($aktif),
            'sudah' => $sudah->count(),
            'libur' => $jumlahLibur,
            'cuti' => $jumlahCuti,
        ];
    }

    /** Jumlah karyawan yang absen masuk melewati batas jam kerja pada suatu tanggal (default hari ini). */
    public function jumlahTerlambatHariIni(string $batasJam = '08:00:00', ?Carbon $tanggal = null): int
    {
        $tanggal ??= now();

        $data = $this->erp()->getResource(
            'Employee Checkin',
            [
                ['log_type', '=', 'IN'],
                ['time', 'between', [$tanggal->copy()->startOfDay()->format('Y-m-d H:i:s'), $tanggal->copy()->endOfDay()->format('Y-m-d H:i:s')]],
            ],
            ['employee', 'time', 'remarks'],
            1000,
        );

        return collect($data)
            ->groupBy('employee')
            ->filter(function ($catatan) use ($batasJam) {
                // Khusus gacima: pakai jam tap dari remarks, bukan waktu sinkron.
                $paling_awal = collect($catatan)
                    ->map(fn ($log) => JamAbsensiService::aktif() ? JamAbsensiService::waktuTap($log) : ($log['time'] ?? null))
                    ->filter()
                    ->sort()
                    ->first();

                return $paling_awal && Carbon::parse($paling_awal)->format('H:i:s') > $batasJam;
            })
            ->count();
    }
}
