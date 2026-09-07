<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;
use Illuminate\Support\Facades\Cache;

/**
 * Alokasi (jatah) cuti karyawan dari doctype "Leave Allocation" pada ERP HPY.
 *
 * Seluruh data dibaca langsung dari ERP; portal hanya menyajikan.
 */
class LeaveAllocationService
{
    public const FIELD = [
        'name', 'employee', 'employee_name', 'department', 'company', 'leave_type',
        'from_date', 'to_date', 'new_leaves_allocated', 'total_leaves_allocated',
        'unused_leaves', 'carry_forward', 'carry_forwarded_leaves_count',
        'leave_period', 'leave_policy', 'leave_policy_assignment', 'description',
        'docstatus', 'creation', 'modified',
    ];

    /** Pemetaan docstatus ERP ke label dan warna badge. */
    public const STATUS = [
        0 => ['label' => 'Draf', 'warna' => 'warning'],
        1 => ['label' => 'Aktif', 'warna' => 'success'],
        2 => ['label' => 'Dibatalkan', 'warna' => 'slate'],
    ];

    public function __construct(protected ErpAuthService $auth) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /**
     * Daftar alokasi cuti berhalaman.
     *
     * @param  array{employee?:string,leave_type?:string,docstatus?:int|string,tahun?:int|string,department?:string,cari?:string}  $filter
     * @return array{data: array, total: int}
     */
    public function daftar(array $filter = [], int $halaman = 1, int $perHalaman = 15): array
    {
        $kondisi = $this->kondisi($filter);

        $total = $this->erp()->countResource('Leave Allocation', $kondisi);

        $data = $this->erp()->getResource(
            'Leave Allocation',
            $kondisi,
            self::FIELD,
            $perHalaman,
            ($halaman - 1) * $perHalaman,
            'from_date desc, employee_name asc',
        );

        return ['data' => array_map([$this, 'rapikan'], $data), 'total' => $total];
    }

    /**
     * Seluruh alokasi yang cocok dengan filter (tanpa halaman), untuk rekap.
     */
    public function semua(array $filter = [], int $maks = 5000): array
    {
        $kondisi = $this->kondisi($filter);
        $hasil = [];
        $mulai = 0;
        $ukuran = 500;

        do {
            $halaman = $this->erp()->getResource('Leave Allocation', $kondisi, self::FIELD, $ukuran, $mulai, 'from_date desc');
            $hasil = array_merge($hasil, $halaman);
            $mulai += $ukuran;
        } while (count($halaman) === $ukuran && $mulai < $maks);

        return array_map([$this, 'rapikan'], $hasil);
    }

    /**
     * Rekap alokasi per jenis cuti: total dialokasikan, sisa, terpakai.
     *
     * @return array<int, array{leave_type:string,jumlah:int,dialokasikan:float,sisa:float,terpakai:float,karyawan:int}>
     */
    public function rekap(array $filter = []): array
    {
        $filter['docstatus'] ??= 1;
        $kelompok = [];

        foreach ($this->semua($filter) as $a) {
            $jenis = $a['leave_type'] ?: '-';
            $k = &$kelompok[$jenis];
            $k['leave_type'] = $jenis;
            $k['jumlah'] = ($k['jumlah'] ?? 0) + 1;
            $k['dialokasikan'] = ($k['dialokasikan'] ?? 0) + $a['total_leaves_allocated'];
            $k['sisa'] = ($k['sisa'] ?? 0) + $a['unused_leaves'];
            $k['terpakai'] = ($k['terpakai'] ?? 0) + $a['terpakai'];
            $k['_karyawan'][$a['employee']] = true;
            unset($k);
        }

        $hasil = [];

        foreach ($kelompok as $k) {
            $k['karyawan'] = count($k['_karyawan']);
            unset($k['_karyawan']);
            $hasil[] = $k;
        }

        usort($hasil, fn ($a, $b) => strnatcasecmp($a['leave_type'], $b['leave_type']));

        return $hasil;
    }

    /** Satu alokasi lengkap berdasarkan nomornya. */
    public function detail(string $nomor): ?array
    {
        try {
            return $this->rapikan($this->erp()->getDocument('Leave Allocation', $nomor));
        } catch (ErpException) {
            return null;
        }
    }

    /* ---------------------------------------------------------------------
     | Data pendukung
     |-------------------------------------------------------------------- */

    /** Jenis cuti yang tersedia (dari cache LeaveService). */
    public function jenisCuti(): array
    {
        return app(LeaveService::class)->jenisCuti();
    }

    /** Daftar periode cuti (Leave Period) untuk penyaring. */
    public function periode(): array
    {
        return Cache::remember('erp:leave-period', now()->addHour(), function () {
            try {
                return $this->erp()->getResource('Leave Period', [], ['name', 'from_date', 'to_date', 'is_active'], 50, 0, 'from_date desc');
            } catch (ErpException) {
                return [];
            }
        });
    }

    /** Tahun-tahun yang memiliki alokasi, untuk penyaring tahun. */
    public function daftarTahun(): array
    {
        return Cache::remember('erp:leave-allocation-tahun', now()->addMinutes(30), function () {
            try {
                $terlama = $this->erp()->getResource('Leave Allocation', [], ['from_date'], 1, 0, 'from_date asc');
                $terbaru = $this->erp()->getResource('Leave Allocation', [], ['to_date'], 1, 0, 'to_date desc');
            } catch (ErpException) {
                return [(int) now()->year];
            }

            $awal = (int) substr((string) ($terlama[0]['from_date'] ?? now()->toDateString()), 0, 4);
            $akhir = (int) substr((string) ($terbaru[0]['to_date'] ?? now()->toDateString()), 0, 4);
            $akhir = max($akhir, (int) now()->year);

            return range($akhir, max($awal, $akhir - 15));
        });
    }

    public function lupakan(): void
    {
        Cache::forget('erp:leave-period');
        Cache::forget('erp:leave-allocation-tahun');
    }

    public static function labelStatus(int|string|null $docstatus): string
    {
        return self::STATUS[(int) $docstatus]['label'] ?? '-';
    }

    public static function warnaStatus(int|string|null $docstatus): string
    {
        return self::STATUS[(int) $docstatus]['warna'] ?? 'slate';
    }

    /* ---------------------------------------------------------------------
     | Internal
     |-------------------------------------------------------------------- */

    protected function kondisi(array $filter): array
    {
        $kondisi = [];

        if (! empty($filter['employee'])) {
            $kondisi[] = ['employee', '=', $filter['employee']];
        }

        if (! empty($filter['leave_type'])) {
            $kondisi[] = ['leave_type', '=', $filter['leave_type']];
        }

        if (! empty($filter['department'])) {
            $kondisi[] = ['department', '=', $filter['department']];
        }

        if (isset($filter['docstatus']) && $filter['docstatus'] !== '') {
            $kondisi[] = ['docstatus', '=', (int) $filter['docstatus']];
        }

        if (! empty($filter['tahun'])) {
            // Alokasi yang periodenya bersinggungan dengan tahun tersebut.
            $tahun = (int) $filter['tahun'];
            $kondisi[] = ['from_date', '<=', "{$tahun}-12-31"];
            $kondisi[] = ['to_date', '>=', "{$tahun}-01-01"];
        }

        if (! empty($filter['cari'])) {
            $kondisi[] = ['employee_name', 'like', '%'.trim($filter['cari']).'%'];
        }

        return $kondisi;
    }

    /** Samakan tipe angka dan tambahkan kolom turunan. */
    protected function rapikan(array $a): array
    {
        $a['new_leaves_allocated'] = (float) ($a['new_leaves_allocated'] ?? 0);
        $a['total_leaves_allocated'] = (float) ($a['total_leaves_allocated'] ?? 0);
        $a['unused_leaves'] = (float) ($a['unused_leaves'] ?? 0);
        $a['carry_forwarded_leaves_count'] = (float) ($a['carry_forwarded_leaves_count'] ?? 0);
        $a['carry_forward'] = (int) ($a['carry_forward'] ?? 0);
        $a['docstatus'] = (int) ($a['docstatus'] ?? 0);
        $a['terpakai'] = max(0, $a['total_leaves_allocated'] - $a['unused_leaves']);
        $a['persen_sisa'] = $a['total_leaves_allocated'] > 0
            ? (int) round($a['unused_leaves'] / $a['total_leaves_allocated'] * 100)
            : 0;

        $hariIni = now()->toDateString();
        $a['berlaku'] = $a['docstatus'] === 1
            && ($a['from_date'] ?? '') <= $hariIni
            && ($a['to_date'] ?? '') >= $hariIni;

        return $a;
    }
}
