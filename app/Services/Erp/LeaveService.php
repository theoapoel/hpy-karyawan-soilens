<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Pengajuan dan persetujuan cuti pada ERP HPY.
 */
class LeaveService
{
    public const FIELD = [
        'name', 'employee', 'employee_name', 'leave_type', 'from_date', 'to_date',
        'total_leave_days', 'status', 'description', 'half_day', 'posting_date',
        'leave_approver', 'docstatus', 'department',
    ];

    public const STATUS = [
        'Open' => ['label' => 'Menunggu', 'warna' => 'warning'],
        'Approved' => ['label' => 'Disetujui', 'warna' => 'success'],
        'Rejected' => ['label' => 'Ditolak', 'warna' => 'danger'],
        'Cancelled' => ['label' => 'Dibatalkan', 'warna' => 'slate'],
    ];

    public function __construct(protected ErpAuthService $auth) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /**
     * Daftar pengajuan cuti.
     *
     * @return array{data: array, total: int}
     */
    public function daftar(array $filter = [], int $halaman = 1, int $perHalaman = 15): array
    {
        $kondisi = [];

        if (! empty($filter['employee'])) {
            $kondisi[] = ['employee', '=', $filter['employee']];
        }

        if (! empty($filter['status'])) {
            $kondisi[] = ['status', '=', $filter['status']];
        }

        if (! empty($filter['leave_type'])) {
            $kondisi[] = ['leave_type', '=', $filter['leave_type']];
        }

        if (! empty($filter['dari']) && ! empty($filter['sampai'])) {
            $kondisi[] = ['from_date', 'between', [$filter['dari'], $filter['sampai']]];
        }

        $total = $this->erp()->countResource('Leave Application', $kondisi);

        $data = $this->erp()->getResource(
            'Leave Application',
            $kondisi,
            self::FIELD,
            $perHalaman,
            ($halaman - 1) * $perHalaman,
            'posting_date desc',
        );

        return ['data' => $data, 'total' => $total];
    }

    /** Satu pengajuan cuti berdasarkan nomornya. */
    public function detail(string $nomor): ?array
    {
        $hasil = $this->erp()->getResource('Leave Application', [['name', '=', $nomor]], self::FIELD, 1);

        return $hasil[0] ?? null;
    }

    /** Ajukan cuti baru. */
    public function ajukan(array $data): array
    {
        $muatan = [
            'employee' => $data['employee'],
            'leave_type' => $data['leave_type'],
            'from_date' => $data['from_date'],
            'to_date' => $data['to_date'],
            'half_day' => ! empty($data['half_day']) ? 1 : 0,
            'description' => $data['description'] ?? null,
            'posting_date' => now()->toDateString(),
            'status' => 'Open',
        ];

        if (! empty($data['half_day']) && ! empty($data['half_day_date'])) {
            $muatan['half_day_date'] = $data['half_day_date'];
        }

        if (! empty($data['leave_approver'])) {
            $muatan['leave_approver'] = $data['leave_approver'];
        }

        return $this->erp()->createDocument('Leave Application', $muatan);
    }

    /** Setujui pengajuan cuti. */
    public function setujui(string $nomor, ?string $catatan = null): array
    {
        return $this->ubahStatus($nomor, 'Approved', $catatan);
    }

    /** Tolak pengajuan cuti. */
    public function tolak(string $nomor, ?string $catatan = null): array
    {
        return $this->ubahStatus($nomor, 'Rejected', $catatan);
    }

    /** Batalkan pengajuan cuti milik sendiri. */
    public function batalkan(string $nomor): array
    {
        return $this->ubahStatus($nomor, 'Cancelled');
    }

    protected function ubahStatus(string $nomor, string $status, ?string $catatan = null): array
    {
        $data = ['status' => $status];

        if ($catatan) {
            $pengaju = $this->detail($nomor);
            $keterangan = trim(($pengaju['description'] ?? '')."\n\nCatatan penyetuju: ".$catatan);
            $data['description'] = $keterangan;
        }

        return $this->erp()->updateDocument('Leave Application', $nomor, $data);
    }

    /* ---------------------------------------------------------------------
     | Data pendukung
     |-------------------------------------------------------------------- */

    /** Jenis cuti yang tersedia. */
    public function jenisCuti(): array
    {
        return Cache::remember('erp:jenis-cuti', now()->addHour(), function () {
            try {
                return collect($this->erp()->getResource('Leave Type', [], ['name', 'is_lwp'], 100, 0, 'name asc'))
                    ->pluck('name')
                    ->all();
            } catch (ErpException $e) {
                return [];
            }
        });
    }

    /**
     * Saldo cuti seorang karyawan untuk setiap jenis cuti.
     *
     * @return array<string, float|null> null berarti saldo tidak tersedia di server
     */
    public function saldo(string $employeeId, ?string $tanggal = null): array
    {
        $tanggal ??= now()->toDateString();
        $hasil = [];

        foreach ($this->jenisCuti() as $jenis) {
            $hasil[$jenis] = $this->saldoSatuJenis($employeeId, $jenis, $tanggal);
        }

        return $hasil;
    }

    protected function saldoSatuJenis(string $employeeId, string $jenis, string $tanggal): ?float
    {
        foreach ((array) config('erp.methods.leave_balance') as $metode) {
            try {
                $balasan = $this->erp()->callMethod($metode, [
                    'employee' => $employeeId,
                    'date' => $tanggal,
                    'leave_type' => $jenis,
                ]);

                if (array_key_exists('message', $balasan)) {
                    return (float) $balasan['message'];
                }
            } catch (ErpException $e) {
                continue;
            }
        }

        return null;
    }

    /** Jumlah karyawan yang sedang cuti pada tanggal tertentu. */
    public function jumlahCutiPada(Carbon $tanggal): int
    {
        try {
            return $this->erp()->countResource('Leave Application', [
                ['status', '=', 'Approved'],
                ['from_date', '<=', $tanggal->toDateString()],
                ['to_date', '>=', $tanggal->toDateString()],
            ]);
        } catch (ErpException $e) {
            return 0;
        }
    }

    /** Jumlah pengajuan yang masih menunggu persetujuan. */
    public function jumlahMenunggu(): int
    {
        try {
            return $this->erp()->countResource('Leave Application', [['status', '=', 'Open']]);
        } catch (ErpException $e) {
            return 0;
        }
    }

    public static function labelStatus(?string $status): string
    {
        return self::STATUS[$status]['label'] ?? ($status ?: '-');
    }

    public static function warnaStatus(?string $status): string
    {
        return self::STATUS[$status]['warna'] ?? 'slate';
    }
}
