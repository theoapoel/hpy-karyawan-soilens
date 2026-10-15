<?php

namespace App\Services\Erp;

/**
 * Slip gaji karyawan pada ERP HPY.
 */
class SalarySlipService
{
    public const FIELD = [
        'name', 'employee', 'employee_name', 'start_date', 'end_date', 'posting_date',
        'status', 'gross_pay', 'total_deduction', 'net_pay', 'rounded_total', 'currency',
    ];

    public function __construct(protected ErpAuthService $auth) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /** Daftar slip gaji milik seorang karyawan. */
    public function daftar(string $employeeId, int $batas = 24): array
    {
        return $this->erp()->getResource(
            'Salary Slip',
            [['employee', '=', $employeeId]],
            self::FIELD,
            $batas,
            0,
            'start_date desc',
        );
    }

    /** Rincian satu slip gaji berikut komponen pendapatan dan potongan. */
    public function detail(string $nomor): array
    {
        return $this->erp()->getDocument('Salary Slip', $nomor);
    }

    /** Berkas PDF slip gaji. */
    public function unduhPdf(string $nomor, ?string $formatCetak = null): string
    {
        $formatCetak ??= config('payroll.format_cetak', 'Salary Slip Standard');

        return $this->erp()->downloadRaw(config('erp.methods.download_pdf'), [
            'doctype' => 'Salary Slip',
            'name' => $nomor,
            'format' => $formatCetak,
            'no_letterhead' => 1, // kop sudah ada di dalam format
        ]);
    }
}
