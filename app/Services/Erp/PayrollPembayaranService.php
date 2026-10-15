<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;

/**
 * Pembayaran gaji sebuah Payroll Entry: membuat dan mengajukan Journal Entry
 * (Bank Entry) debit Hutang Gaji, kredit kas/bank, sebesar total gaji bersih
 * slip yang sudah diajukan.
 *
 * Jurnal disusun sendiri (bukan lewat metode make_bank_entry /
 * make_payment_entry milik ERP) agar berjalan sama di ERPNext 13 dan 15,
 * yang berbeda nama metode dan field akun pembayarannya.
 */
class PayrollPembayaranService
{
    public function __construct(protected ErpAuthService $auth) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /** Ringkasan pembayaran: Payroll Entry, slip terajukan, total, dan jurnal yang sudah ada. */
    public function ringkasan(string $payrollEntry): array
    {
        $pe = $this->erp()->getDocument('Payroll Entry', $payrollEntry);

        $slip = $this->erp()->getResource('Salary Slip', [
            ['payroll_entry', '=', $payrollEntry], ['docstatus', '=', 1],
        ], ['name', 'employee', 'employee_name', 'net_pay', 'rounded_total'], 500, 0, 'employee_name asc');

        $total = collect($slip)->sum(fn ($s) => (float) ($s['rounded_total'] ?: $s['net_pay']));

        return [
            'payroll_entry' => $pe,
            'slip' => $slip,
            'total' => $total,
            'jurnal' => $this->jurnalPembayaran($payrollEntry),
        ];
    }

    /** Journal Entry pembayaran yang merujuk Payroll Entry ini (draf atau terajukan). */
    public function jurnalPembayaran(string $payrollEntry): array
    {
        return $this->erp()->getResource('Journal Entry', [
            ['Journal Entry Account', 'reference_type', '=', 'Payroll Entry'],
            ['Journal Entry Account', 'reference_name', '=', $payrollEntry],
            ['voucher_type', '=', 'Bank Entry'],
            ['docstatus', '<', 2],
        ], ['name', 'posting_date', 'total_debit', 'docstatus'], 20, 0, 'posting_date desc');
    }

    /** Akun kas/bank perusahaan sebagai pilihan sumber pembayaran: [nama => label]. */
    public function akunPembayaran(string $company): array
    {
        $akun = $this->erp()->getResource('Account', [
            ['company', '=', $company], ['is_group', '=', 0], ['disabled', '=', 0],
            ['account_type', 'in', ['Bank', 'Cash']],
        ], ['name', 'account_type'], 100, 0, 'account_type asc, name asc');

        return collect($akun)->mapWithKeys(fn ($a) => [$a['name'] => $a['name'].' ('.($a['account_type'] === 'Cash' ? 'Kas' : 'Bank').')'])->all();
    }

    /** Akun pembayaran bawaan perusahaan (bank, lalu kas). */
    public function akunBawaan(string $company): ?string
    {
        $c = $this->erp()->getDocument('Company', $company);

        return $c['default_bank_account'] ?: ($c['default_cash_account'] ?: null);
    }

    /**
     * Buat dan ajukan jurnal pembayaran gaji. Mengembalikan nomor Journal Entry.
     */
    public function bayar(string $payrollEntry, string $akunPembayaran, string $tanggal, ?string $keterangan = null): string
    {
        $r = $this->ringkasan($payrollEntry);
        $pe = $r['payroll_entry'];

        if ((int) $pe['docstatus'] !== 1) {
            throw new ErpException('Payroll Entry belum diajukan (submit).');
        }

        if (! $r['slip']) {
            throw new ErpException('Belum ada slip gaji yang diajukan pada Payroll Entry ini. Ajukan slip gaji terlebih dahulu.');
        }

        if ($r['jurnal']) {
            throw new ErpException('Gaji untuk Payroll Entry ini sudah pernah dibayarkan lewat jurnal '.$r['jurnal'][0]['name'].'. Batalkan jurnal itu bila ingin mengulang.');
        }

        if ($r['total'] <= 0) {
            throw new ErpException('Total gaji bersih nol; tidak ada yang dibayarkan.');
        }

        $akunHutang = $pe['payroll_payable_account'] ?? null;
        if (! $akunHutang) {
            throw new ErpException('Akun Hutang Gaji pada Payroll Entry kosong.');
        }

        $periode = \Illuminate\Support\Carbon::parse($pe['start_date'])->translatedFormat('F Y');
        $remark = $keterangan ?: "Pembayaran gaji $periode ({$payrollEntry}), ".count($r['slip']).' karyawan.';

        $jurnal = $this->erp()->createDocument('Journal Entry', [
            'voucher_type' => 'Bank Entry',
            'company' => $pe['company'],
            'posting_date' => $tanggal,
            'cheque_no' => $payrollEntry,
            'cheque_date' => $tanggal,
            'user_remark' => $remark,
            'multi_currency' => 0,
            'accounts' => [
                [
                    'account' => $akunHutang,
                    'debit_in_account_currency' => $r['total'],
                    'credit_in_account_currency' => 0,
                    'cost_center' => $pe['cost_center'] ?? null,
                    'reference_type' => 'Payroll Entry',
                    'reference_name' => $payrollEntry,
                ],
                [
                    'account' => $akunPembayaran,
                    'debit_in_account_currency' => 0,
                    'credit_in_account_currency' => $r['total'],
                    'cost_center' => $pe['cost_center'] ?? null,
                ],
            ],
        ]);

        $this->erp()->updateDocument('Journal Entry', $jurnal['name'], ['docstatus' => 1]);

        return $jurnal['name'];
    }
}
