<?php

namespace App\Console\Commands;

use App\Exceptions\ErpException;
use App\Services\Erp\ErpClient;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Mengisi transaksi payroll contoh untuk satu bulan dari config payroll.transaksi_contoh
 * (Gaji Tambahan termasuk angsuran kasbon, Insentif Karyawan, Bonus Retensi),
 * lalu menyiapkan draf Payroll Entry bulan itu berisi seluruh karyawan.
 *
 * Contoh: php artisan erp:payroll-contoh --bulan=2026-07 --tulis --usr=… --pwd=…
 *         tambahkan --ajukan agar dokumen transaksi langsung diajukan (submit),
 *         karena hanya dokumen terajukan yang ikut dihitung pada slip gaji.
 */
class ErpPayrollContohCommand extends Command
{
    protected $signature = 'erp:payroll-contoh
                            {--bulan= : Periode, format YYYY-MM (bawaan: bulan berjalan)}
                            {--tulis : Tulis ke ERP HPY (tanpa ini hanya pratinjau)}
                            {--ajukan : Ajukan (submit) dokumen transaksi yang dibuat}
                            {--tanpa-payroll-entry : Jangan buat draf Payroll Entry}
                            {--usr= : Email pengguna ERP HPY}
                            {--pwd= : Kata sandi pengguna ERP HPY}';

    protected $description = 'Mengisi transaksi payroll contoh (lembur, bonus, kasbon, insentif) untuk satu bulan di ERP HPY';

    protected ErpClient $erp;

    protected bool $tulis = false;

    protected string $company = '';

    protected array $karyawan = [];

    public function handle(ErpClient $erp): int
    {
        $this->erp = $erp;
        $this->tulis = (bool) $this->option('tulis');
        $awal = ($this->option('bulan') ? Carbon::createFromFormat('Y-m', $this->option('bulan')) : now())->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $this->line('Periode : '.$awal->translatedFormat('F Y'));
        $this->line('Mode    : '.($this->tulis ? 'TULIS'.($this->option('ajukan') ? ' + AJUKAN' : ' (draf)') : 'pratinjau'));
        $this->newLine();

        try {
            if ($this->option('usr') && $this->option('pwd')) {
                $erp->withSession($erp->login($this->option('usr'), $this->option('pwd'))['sid']);
            } else {
                $erp->withApiKey();
            }

            $company = $this->erp->getResource('Company', config('payroll.company') ? [['name', '=', config('payroll.company')]] : [], ['name'], 1);
            $this->company = $company[0]['name'] ?? throw new ErpException('Company tidak ditemukan.');

            foreach ($this->erp->getResource('Employee', [['company', '=', $this->company], ['status', '=', 'Active']], ['name', 'employee_name'], 500) as $e) {
                $this->karyawan[$e['employee_name']] = $e['name'];
            }

            $this->transaksi($awal, $akhir);

            if (! $this->option('tanpa-payroll-entry')) {
                $this->payrollEntry($awal, $akhir);
            }
        } catch (ErpException $e) {
            $this->error('Gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info($this->tulis ? 'Selesai.' : 'Pratinjau selesai. Tambahkan --tulis untuk menulis.');

        return self::SUCCESS;
    }

    protected function transaksi(Carbon $awal, Carbon $akhir): void
    {
        $this->info('1. Transaksi contoh');
        $tanggal = $akhir->toDateString();

        foreach (config('payroll.transaksi_contoh', []) as $t) {
            $employee = $this->karyawan[$t['karyawan']] ?? null;
            if (! $employee) {
                $this->warn("  ! {$t['karyawan']} tidak ditemukan; lewati.");

                continue;
            }

            if ($t['jenis'] === 'bonus_retensi' && $akhir->isPast()) {
                $this->warn("  ! Bonus retensi {$t['karyawan']} dilewati: ERP mewajibkan tanggal bayar di masa depan (periode ini sudah lewat).");

                continue;
            }

            [$doctype, $data, $label] = match ($t['jenis']) {
                'gaji_tambahan' => $this->gajiTambahan($employee, $t, $awal, $akhir),
                'insentif' => ['Employee Incentive', [
                    'employee' => $employee, 'company' => $this->company, 'currency' => config('payroll.currency'),
                    'salary_component' => $t['komponen'], 'incentive_amount' => $t['jumlah'], 'payroll_date' => $tanggal,
                ], "Insentif {$t['karyawan']} {$t['komponen']} ".number_format($t['jumlah'], 0, ',', '.')],
                'bonus_retensi' => ['Retention Bonus', [
                    'employee' => $employee, 'company' => $this->company, 'currency' => config('payroll.currency'),
                    'salary_component' => $t['komponen'], 'bonus_amount' => $t['jumlah'], 'bonus_payment_date' => $tanggal,
                ], "Bonus retensi {$t['karyawan']} ".number_format($t['jumlah'], 0, ',', '.')],
            };

            $filterAda = $doctype === 'Additional Salary'
                ? [['employee', '=', $employee], ['salary_component', '=', $t['komponen']], ['docstatus', '<', 2], ['amount', '=', $t['jumlah']],
                    [empty($t['angsuran']) ? 'payroll_date' : 'from_date', '=', empty($t['angsuran']) ? $tanggal : $awal->toDateString()]]
                : [['employee', '=', $employee], ['docstatus', '<', 2], [$doctype === 'Employee Incentive' ? 'payroll_date' : 'bonus_payment_date', '=', $tanggal]];

            $ada = $this->erp->getResource($doctype, $filterAda, ['name', 'docstatus'], 1);
            if ($ada) {
                $this->line("  = sudah ada: $label ({$ada[0]['name']})");
                if ($ada[0]['docstatus'] == 0) {
                    $this->ajukan($doctype, $ada[0]['name']);
                }

                continue;
            }

            if (! $this->tulis) {
                $this->line("  + [pratinjau] $doctype: $label");

                continue;
            }

            $dok = $this->erp->createDocument($doctype, $data);
            $this->line("  + $doctype {$dok['name']}: $label");
            $this->ajukan($doctype, $dok['name']);
        }

        $this->newLine();
    }

    protected function gajiTambahan(string $employee, array $t, Carbon $awal, Carbon $akhir): array
    {
        $data = [
            'employee' => $employee,
            'company' => $this->company,
            'currency' => config('payroll.currency'),
            'salary_component' => $t['komponen'],
            'amount' => $t['jumlah'],
            'overwrite_salary_structure_amount' => 0,
            'deduct_full_tax_on_selected_payroll_date' => ! empty($t['pajak_penuh']) ? 1 : 0,
        ];

        if (! empty($t['angsuran'])) {
            $data['is_recurring'] = 1;
            $data['from_date'] = $awal->toDateString();
            $data['to_date'] = $awal->copy()->addMonths($t['angsuran'] - 1)->endOfMonth()->toDateString();
            $label = "{$t['karyawan']} {$t['komponen']} ".number_format($t['jumlah'], 0, ',', '.')." x {$t['angsuran']} bulan ({$data['from_date']} s.d. {$data['to_date']})";
        } else {
            $data['payroll_date'] = $akhir->toDateString();
            $label = "{$t['karyawan']} {$t['komponen']} ".number_format($t['jumlah'], 0, ',', '.');
        }

        if (! empty($t['keterangan'])) {
            $label .= " — {$t['keterangan']}";
        }

        return ['Additional Salary', $data, $label];
    }

    protected function ajukan(string $doctype, string $nama): void
    {
        if (! $this->tulis || ! $this->option('ajukan')) {
            return;
        }

        $this->erp->updateDocument($doctype, $nama, ['docstatus' => 1]);
        $this->line("    diajukan: $nama");
    }

    protected function payrollEntry(Carbon $awal, Carbon $akhir): void
    {
        $this->info('2. Draf Payroll Entry '.$awal->translatedFormat('F Y'));

        $ada = $this->erp->getResource('Payroll Entry', [
            ['company', '=', $this->company], ['start_date', '=', $awal->toDateString()], ['docstatus', '<', 2],
        ], ['name', 'docstatus'], 1);

        if ($ada) {
            $this->line("  = sudah ada: {$ada[0]['name']} (docstatus {$ada[0]['docstatus']})");

            return;
        }

        if (! $this->tulis) {
            $this->line('  + [pratinjau] Payroll Entry '.$awal->toDateString().' s.d. '.$akhir->toDateString());

            return;
        }

        $co = $this->erp->getDocument('Company', $this->company);
        $pe = $this->erp->createDocument('Payroll Entry', [
            'company' => $this->company,
            'currency' => config('payroll.currency'),
            'exchange_rate' => 1,
            'posting_date' => $akhir->toDateString(),
            'payroll_frequency' => config('payroll.frequency'),
            'start_date' => $awal->toDateString(),
            'end_date' => $akhir->toDateString(),
            'payroll_payable_account' => $co['default_payroll_payable_account'] ?? null,
            'cost_center' => $co['cost_center'] ?? null,
        ]);

        // fill_employee_details hanya mengisi memori server; simpan ulang daftar karyawannya.
        $balasan = $this->erp->callMethod('run_doc_method', ['dt' => 'Payroll Entry', 'dn' => $pe['name'], 'method' => 'fill_employee_details'], 'POST');
        $emp = array_map(fn ($b) => collect($b)->except(['name', 'owner', 'creation', 'modified', 'modified_by', 'parent', 'parentfield', 'parenttype', 'idx', 'docstatus', 'doctype'])->all(), $balasan['docs'][0]['employees'] ?? []);
        $this->erp->updateDocument('Payroll Entry', $pe['name'], ['employees' => $emp, 'number_of_employees' => count($emp)]);

        $this->line("  + Payroll Entry {$pe['name']}: ".count($emp).' karyawan (draf; ajukan lalu Buat Slip Gaji di portal)');
    }
}
