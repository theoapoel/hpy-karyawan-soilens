<?php

namespace App\Console\Commands;

use App\Exceptions\ErpException;
use App\Services\Erp\ErpClient;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Menyiapkan payroll Indonesia di ERP HPY dari cetakan config/payroll.php:
 * Salary Component, Income Tax Slab (per status PTKP), Payroll Period,
 * Salary Structure, karyawan contoh + Salary Structure Assignment, dan
 * slip gaji draf bulan berjalan sebagai pembuktian.
 *
 * Contoh:
 *   php artisan erp:payroll-siapkan                 # pratinjau, tidak menulis
 *   php artisan erp:payroll-siapkan --tulis         # tulis ke ERP HPY (kunci API)
 *   php artisan erp:payroll-siapkan --tulis --usr=hr@perusahaan.com --pwd=rahasia
 */
class ErpPayrollSiapkanCommand extends Command
{
    protected $signature = 'erp:payroll-siapkan
                            {--tulis : Benar-benar menulis ke ERP HPY (tanpa ini hanya pratinjau)}
                            {--perbarui : Perbarui komponen gaji yang sudah ada}
                            {--tanpa-karyawan : Lewati pembuatan karyawan contoh dan penetapan gaji}
                            {--tanpa-slip : Jangan buat slip gaji draf bulan berjalan}
                            {--bulan= : Periode slip draf, format YYYY-MM (bawaan: bulan berjalan)}
                            {--usr= : Email pengguna ERP HPY (opsional, bila tidak memakai kunci API)}
                            {--pwd= : Kata sandi pengguna ERP HPY}';

    protected $description = 'Menyiapkan komponen, struktur gaji, PPh 21, dan karyawan contoh payroll Indonesia di ERP HPY';

    protected ErpClient $erp;

    protected array $cfg;

    protected bool $tulis = false;

    protected string $company = '';

    protected string $abbr = '';

    protected ?string $akunHutangGaji = null;

    protected ?string $holidayList = null;

    /** Cache meta doctype: nama doctype => daftar fieldname. */
    protected array $meta = [];

    public function handle(ErpClient $erp): int
    {
        $this->erp = $erp;
        $this->cfg = config('payroll');
        $this->tulis = (bool) $this->option('tulis');

        $this->line('Server ERP HPY : '.config('erp.url'));
        $this->line('Mode           : '.($this->tulis ? 'TULIS ke ERP HPY' : 'pratinjau (tambahkan --tulis untuk menulis)'));
        $this->newLine();

        try {
            $this->autentikasi();
            $this->siapkanPerusahaan();

            $this->komponenGaji();
            $this->tarifPph21();
            $this->periodePayroll();
            $this->strukturGaji();

            if (! $this->option('tanpa-karyawan')) {
                $this->karyawanContoh();

                if (! $this->option('tanpa-slip')) {
                    $this->slipGajiContoh();
                }
            }
        } catch (ErpException $e) {
            $this->newLine();
            $this->error('Gagal: '.$e->getMessage().($e->status ? " (HTTP {$e->status})" : ''));

            return self::FAILURE;
        }

        $this->newLine();
        $this->info($this->tulis ? 'Selesai. Payroll siap dipakai di ERP HPY.' : 'Pratinjau selesai. Jalankan ulang dengan --tulis untuk menulis ke ERP HPY.');

        return self::SUCCESS;
    }

    /* ---------------------------------------------------------------------
     | Persiapan
     |-------------------------------------------------------------------- */

    protected function autentikasi(): void
    {
        $usr = $this->option('usr');
        $pwd = $this->option('pwd');

        if ($usr && $pwd) {
            $sesi = $this->erp->login($usr, $pwd);
            $this->erp->withSession($sesi['sid']);
            $this->info('Masuk sebagai '.($sesi['full_name'] ?? $usr));

            return;
        }

        if (! $this->erp->hasApiKey()) {
            throw new ErpException('Isi ERP_API_KEY/ERP_API_SECRET, atau jalankan dengan --usr dan --pwd.');
        }

        $this->erp->withApiKey();
        $this->info('Memakai kunci API: '.($this->erp->penggunaAktif() ?? 'pengguna tidak terdeteksi'));
    }

    protected function siapkanPerusahaan(): void
    {
        $fields = ['name', 'abbr', 'default_currency', 'default_payroll_payable_account', 'default_holiday_list'];
        $nama = $this->cfg['company'];

        $daftar = $this->erp->getResource('Company', $nama ? [['name', '=', $nama]] : [], $fields, 1);

        if (! $daftar) {
            throw new ErpException($nama ? "Company \"$nama\" tidak ditemukan di ERP HPY." : 'Belum ada Company di ERP HPY.');
        }

        $company = $daftar[0];
        $this->company = $company['name'];
        $this->abbr = $company['abbr'] ?? '';
        $this->line('Perusahaan     : '.$this->company.' ('.($company['default_currency'] ?? '?').')');

        $this->akunHutangGaji = $company['default_payroll_payable_account'] ?: $this->pastikanAkunHutangGaji();
        $this->holidayList = $company['default_holiday_list'] ?: $this->pastikanHolidayList();

        $bawaan = [];
        if ($this->akunHutangGaji && ! $company['default_payroll_payable_account']) {
            $bawaan['default_payroll_payable_account'] = $this->akunHutangGaji;
        }
        if ($this->holidayList && ! $company['default_holiday_list']) {
            $bawaan['default_holiday_list'] = $this->holidayList;
        }
        if ($bawaan && $this->tulis) {
            $this->erp->updateDocument('Company', $this->company, $bawaan);
            $this->line('  ~ bawaan perusahaan diperbarui: '.implode(', ', array_keys($bawaan)));
        }

        foreach ($this->cfg['akun_buat'] ?? [] as $namaAkun) {
            $this->pastikanAkunKewajiban($namaAkun);
        }

        $this->line('Hutang gaji    : '.($this->akunHutangGaji ?? 'BELUM ADA (pilih manual di Proses Payroll)'));
        $this->line('Daftar libur   : '.($this->holidayList ?? 'BELUM ADA (slip gaji butuh Holiday List)'));

        $fiskal = $this->erp->getResource('Fiscal Year', [
            ['year_start_date', '<=', now()->toDateString()],
            ['year_end_date', '>=', now()->toDateString()],
        ], ['name'], 1);
        $this->line('Tahun fiskal   : '.($fiskal[0]['name'] ?? 'BELUM ADA untuk tanggal hari ini'));

        if (($company['default_currency'] ?? 'IDR') !== $this->cfg['currency']) {
            $this->warn('Mata uang perusahaan berbeda dari config payroll ('.$this->cfg['currency'].').');
        }

        $this->newLine();
    }

    /** Cari akun hutang gaji; bila tidak ada, buat di bawah grup "Biaya Yang Akan di Bayar" (atau grup kewajiban pertama yang cocok). */
    protected function pastikanAkunHutangGaji(): ?string
    {
        foreach (['%Hutang Gaji%', '%Gaji%', '%Salary%', '%Payroll%'] as $pola) {
            $akun = $this->erp->getResource('Account', [
                ['company', '=', $this->company], ['is_group', '=', 0],
                ['root_type', '=', 'Liability'], ['name', 'like', $pola],
            ], ['name'], 1);

            if ($akun) {
                return $akun[0]['name'];
            }
        }

        $induk = null;
        foreach (['%Biaya Yang Akan di Bayar%', '%Hutang Lain%', '%Current Liabilities%', '%Pasiva Lancar%'] as $pola) {
            $grup = collect($this->erp->getResource('Account', [
                ['company', '=', $this->company], ['is_group', '=', 1],
                ['root_type', '=', 'Liability'], ['name', 'like', $pola],
            ], ['name'], 10, 0, 'lft asc'))->reject(fn ($g) => str_contains($g['name'], 'Freight'));
            if ($grup->isNotEmpty()) {
                $induk = $grup->last()['name'];
                break;
            }
        }

        if (! $induk) {
            $this->warn('  ! Tidak menemukan grup akun kewajiban untuk menampung Hutang Gaji.');

            return null;
        }

        $dok = $this->buat('Account', [
            'account_name' => 'Hutang Gaji',
            'parent_account' => $induk,
            'company' => $this->company,
            'is_group' => 0,
            'account_currency' => $this->cfg['currency'],
        ], "Hutang Gaji (induk: $induk)");

        return $dok['name'] ?? null;
    }

    /** Buat akun kewajiban bernama $nama (tanpa akhiran) di bawah induk Hutang Gaji bila belum ada. */
    protected function pastikanAkunKewajiban(string $nama): ?string
    {
        $penuh = $this->abbr ? "$nama - {$this->abbr}" : $nama;

        if ($this->ada('Account', [['name', '=', $penuh]])) {
            return $penuh;
        }

        $induk = $this->akunHutangGaji ? ($this->erp->getDocument('Account', $this->akunHutangGaji)['parent_account'] ?? null) : null;

        if (! $induk) {
            $this->warn("  ! Tidak bisa membuat akun $nama: induk tidak diketahui.");

            return null;
        }

        $dok = $this->buat('Account', [
            'account_name' => $nama, 'parent_account' => $induk, 'company' => $this->company,
            'is_group' => 0, 'account_currency' => $this->cfg['currency'],
        ], "$nama (induk: $induk)");

        return $dok['name'] ?? $penuh;
    }

    /** Akun buku besar untuk sebuah komponen menurut config payroll.akun_komponen. */
    protected function akunKomponen(array $k, string $tipe): ?string
    {
        $peta = $this->cfg['akun_komponen'] ?? null;
        if (! $peta) {
            return null;
        }

        $nama = $peta['per_singkatan'][$k['salary_component_abbr']] ?? null;
        if (! $nama) {
            $nama = $tipe === 'Earning'
                ? (str_contains($k['salary_component'], '(Perusahaan)') ? $peta['pendapatan_perusahaan'] : $peta['pendapatan'])
                : $peta['potongan'];
        }

        return $this->abbr ? "$nama - {$this->abbr}" : $nama;
    }

    /** Cari Holiday List tahun berjalan; bila tidak ada, buat dengan libur Minggu + libur nasional Indonesia. */
    protected function pastikanHolidayList(): ?string
    {
        $daftar = $this->erp->getResource('Holiday List', [
            ['to_date', '>=', now()->startOfYear()->toDateString()],
        ], ['name'], 1, 0, 'to_date desc');

        if ($daftar) {
            return $daftar[0]['name'];
        }

        $tahun = $this->cfg['tahun'];
        $nama = "Libur Nasional $tahun";
        $holidays = [];

        foreach ($this->cfg['libur_nasional'] as $tanggal => $keterangan) {
            $holidays[] = ['holiday_date' => $tanggal, 'description' => $keterangan, 'weekly_off' => 0];
        }

        $hari = Carbon::create($tahun, 1, 1);
        while ($hari->year === $tahun) {
            if ($hari->isSunday() && ! isset($this->cfg['libur_nasional'][$hari->toDateString()])) {
                $holidays[] = ['holiday_date' => $hari->toDateString(), 'description' => 'Minggu', 'weekly_off' => 1];
            }
            $hari->addDay();
        }

        usort($holidays, fn ($a, $b) => strcmp($a['holiday_date'], $b['holiday_date']));

        $dok = $this->buat('Holiday List', [
            'holiday_list_name' => $nama,
            'from_date' => "$tahun-01-01",
            'to_date' => "$tahun-12-31",
            'weekly_off' => 'Sunday',
            'holidays' => $holidays,
        ], "$nama (".count($holidays).' hari libur)');

        return $dok['name'] ?? null;
    }

    /** Daftar fieldname sebuah doctype, untuk menyesuaikan perbedaan versi ERP. */
    protected function fieldDoctype(string $doctype): array
    {
        if (! isset($this->meta[$doctype])) {
            try {
                $hasil = $this->erp->callMethod('frappe.desk.form.load.getdoctype', ['doctype' => $doctype]);
                $dok = collect($hasil['docs'] ?? [])->firstWhere('name', $doctype) ?? [];
                $this->meta[$doctype] = array_column($dok['fields'] ?? [], 'fieldname');
            } catch (ErpException) {
                $this->meta[$doctype] = [];
            }
        }

        return $this->meta[$doctype];
    }

    protected function punyaField(string $doctype, string $field): bool
    {
        $fields = $this->fieldDoctype($doctype);

        return ! $fields || in_array($field, $fields, true);
    }

    protected function ada(string $doctype, array $filters, array $fields = ['name']): ?array
    {
        $baris = $this->erp->getResource($doctype, $filters, array_unique([...$fields, 'name']), 1);

        return $baris[0] ?? null;
    }

    protected function buat(string $doctype, array $data, string $label): ?array
    {
        if (! $this->tulis) {
            $this->line("  + [pratinjau] $doctype: $label");

            return null;
        }

        $dok = $this->erp->createDocument($doctype, $data);
        $this->line("  + $doctype: ".($dok['name'] ?? $label));

        return $dok;
    }

    protected function submit(string $doctype, string $nama): void
    {
        if (! $this->tulis) {
            return;
        }

        $this->erp->updateDocument($doctype, $nama, ['docstatus' => 1]);
        $this->line("    diajukan (submit): $nama");
    }

    /* ---------------------------------------------------------------------
     | 1. Salary Component
     |-------------------------------------------------------------------- */

    protected function komponenGaji(): void
    {
        $this->info('1. Komponen gaji (Salary Component)');

        foreach (['earnings' => 'Earning', 'deductions' => 'Deduction'] as $grup => $tipe) {
            foreach ($this->cfg['komponen'][$grup] as $k) {
                $data = $this->muatanKomponen($k, $tipe);
                $nama = $k['salary_component'];
                $sudah = $this->ada('Salary Component', [['name', '=', $nama]]);

                if ($sudah && ! $this->option('perbarui')) {
                    $this->line("  = sudah ada: $nama");

                    continue;
                }

                if ($sudah) {
                    if ($this->tulis) {
                        $this->erp->updateDocument('Salary Component', $nama, $data);
                    }
                    $this->line('  ~ '.($this->tulis ? '' : '[pratinjau] ')."diperbarui: $nama");

                    continue;
                }

                $this->buat('Salary Component', $data, "$nama ({$k['salary_component_abbr']})");
            }
        }

        $this->newLine();
    }

    protected function muatanKomponen(array $k, string $tipe): array
    {
        $data = [
            'salary_component' => $k['salary_component'],
            'salary_component_abbr' => $k['salary_component_abbr'],
            'type' => $tipe,
            'description' => $k['description'] ?? '',
            'depends_on_payment_days' => $k['depends_on_payment_days'] ?? 0,
            'is_tax_applicable' => $k['is_tax_applicable'] ?? 0,
            'deduct_full_tax_on_selected_payroll_date' => $k['deduct_full_tax_on_selected_payroll_date'] ?? 0,
            'variable_based_on_taxable_salary' => $k['variable_based_on_taxable_salary'] ?? 0,
            'is_income_tax_component' => $k['is_income_tax_component'] ?? 0,
            'exempted_from_income_tax' => $k['exempted_from_income_tax'] ?? 0,
            'statistical_component' => $k['statistical_component'] ?? 0,
            'do_not_include_in_total' => $k['do_not_include_in_total'] ?? 0,
            'round_to_the_nearest_integer' => 1,
            'disabled' => 0,
            'amount_based_on_formula' => isset($k['formula']) ? 1 : 0,
            'formula' => $k['formula'] ?? '',
            'amount' => $k['amount'] ?? 0,
        ];

        if ($akun = $this->akunKomponen($k, $tipe)) {
            $data['accounts'] = [['company' => $this->company, 'account' => $akun]];
        }

        // Field yang tidak dikenal versi server dibuang agar tidak ditolak.
        $dikenal = $this->fieldDoctype('Salary Component');

        return $dikenal ? array_intersect_key($data, array_flip($dikenal)) : $data;
    }

    /** Baris child Salary Detail untuk Salary Structure. */
    protected function barisStruktur(array $k): array
    {
        $baris = [
            'salary_component' => $k['salary_component'],
            'abbr' => $k['salary_component_abbr'],
            'amount_based_on_formula' => isset($k['formula']) ? 1 : 0,
            'formula' => $k['formula'] ?? '',
            'amount' => $k['amount'] ?? 0,
            'depends_on_payment_days' => $k['depends_on_payment_days'] ?? 0,
            'is_tax_applicable' => $k['is_tax_applicable'] ?? 0,
            'statistical_component' => $k['statistical_component'] ?? 0,
            'do_not_include_in_total' => $k['do_not_include_in_total'] ?? 0,
            'variable_based_on_taxable_salary' => $k['variable_based_on_taxable_salary'] ?? 0,
            'exempted_from_income_tax' => $k['exempted_from_income_tax'] ?? 0,
            'deduct_full_tax_on_selected_payroll_date' => $k['deduct_full_tax_on_selected_payroll_date'] ?? 0,
        ];

        $dikenal = $this->fieldDoctype('Salary Detail');

        return $dikenal ? array_intersect_key($baris, array_flip($dikenal)) : $baris;
    }

    /* ---------------------------------------------------------------------
     | 2. Income Tax Slab per status PTKP
     |-------------------------------------------------------------------- */

    protected function tarifPph21(): void
    {
        $pph = $this->cfg['pph21'];

        if (! $pph['aktif']) {
            return;
        }

        $this->info('2. Tarif PPh 21 (Income Tax Slab) per status PTKP');

        $slabs = [];
        $dari = 0;
        foreach ($pph['lapisan'] as [$persen, $sampai]) {
            $slabs[] = ['from_amount' => $dari, 'to_amount' => $sampai ?: 0, 'percent_deduction' => $persen];
            $dari = $sampai + 1;
        }

        foreach ($pph['ptkp'] as $status => $nilai) {
            $nama = $this->namaSlab($status);
            $sudah = $this->ada('Income Tax Slab', [['name', '=', $nama]], ['docstatus']);

            if ($sudah) {
                $this->line("  = sudah ada: $nama".($sudah['docstatus'] == 0 ? ' (draf)' : ''));
                if ($sudah['docstatus'] == 0) {
                    $this->submit('Income Tax Slab', $nama);
                }

                continue;
            }

            $dok = $this->buat('Income Tax Slab', [
                'name' => $nama,
                'effective_from' => $this->cfg['tahun'].'-01-01',
                'company' => $this->company,
                'currency' => $this->cfg['currency'],
                'allow_tax_exemption' => 1,
                'standard_tax_exemption_amount' => $nilai,
                'disabled' => 0,
                'slabs' => $slabs,
            ], "$nama (PTKP Rp ".number_format($nilai, 0, ',', '.').')');

            if ($dok) {
                $this->submit('Income Tax Slab', $dok['name']);
            }
        }

        $this->newLine();
    }

    protected function namaSlab(string $ptkp): string
    {
        return $this->cfg['pph21']['nama_slab'].' '.$ptkp;
    }

    /* ---------------------------------------------------------------------
     | 3. Payroll Period
     |-------------------------------------------------------------------- */

    protected function periodePayroll(): void
    {
        $this->info('3. Periode payroll (Payroll Period)');

        $nama = $this->cfg['periode'];
        $tahun = $this->cfg['tahun'];

        if ($this->ada('Payroll Period', [['name', '=', $nama]])) {
            $this->line("  = sudah ada: $nama");
        } else {
            $this->buat('Payroll Period', [
                'name' => $nama,
                'company' => $this->company,
                'start_date' => "$tahun-01-01",
                'end_date' => "$tahun-12-31",
            ], "$nama ($tahun-01-01 s.d. $tahun-12-31)");
        }

        $this->newLine();
    }

    /* ---------------------------------------------------------------------
     | 4. Salary Structure
     |-------------------------------------------------------------------- */

    protected function strukturGaji(): void
    {
        $this->info('4. Struktur gaji (Salary Structure)');

        $nama = $this->cfg['struktur'];
        $earnings = collect($this->cfg['komponen']['earnings'])->filter(fn ($k) => $k['di_struktur'] ?? true)->map(fn ($k) => $this->barisStruktur($k))->values()->all();
        $deductions = collect($this->cfg['komponen']['deductions'])->filter(fn ($k) => $k['di_struktur'] ?? true)->map(fn ($k) => $this->barisStruktur($k))->values()->all();

        $data = [
            'name' => $nama,
            'company' => $this->company,
            'currency' => $this->cfg['currency'],
            'payroll_frequency' => $this->cfg['frequency'],
            'is_active' => 'Yes',
            'earnings' => $earnings,
            'deductions' => $deductions,
        ];

        $sudah = $this->ada('Salary Structure', [['name', '=', $nama]], ['docstatus']);

        if ($sudah && $sudah['docstatus'] == 1) {
            $this->line("  = sudah ada dan diajukan: $nama");
        } elseif ($sudah && $sudah['docstatus'] == 0) {
            if ($this->tulis) {
                $this->erp->updateDocument('Salary Structure', $nama, $data);
            }
            $this->line('  ~ '.($this->tulis ? '' : '[pratinjau] ')."draf diperbarui: $nama");
            $this->submit('Salary Structure', $nama);
        } elseif ($sudah) {
            throw new ErpException("Struktur \"$nama\" berstatus dibatalkan; ganti nama struktur di config/payroll.php.");
        } else {
            $dok = $this->buat('Salary Structure', $data, $nama.' ('.count($earnings).' pendapatan, '.count($deductions).' potongan)');
            if ($dok) {
                $this->submit('Salary Structure', $dok['name']);
            }
        }

        $this->tabelStruktur($earnings, $deductions);
        $this->newLine();
    }

    protected function tabelStruktur(array $earnings, array $deductions): void
    {
        $baris = [];
        foreach ([['Pendapatan', $earnings], ['Potongan', $deductions]] as [$grup, $daftar]) {
            foreach ($daftar as $d) {
                $catatan = [];
                if ($d['statistical_component'] ?? 0) {
                    $catatan[] = 'statistik';
                }
                if ($d['do_not_include_in_total'] ?? 0) {
                    $catatan[] = 'tidak masuk total';
                }
                if ($d['exempted_from_income_tax'] ?? 0) {
                    $catatan[] = 'pengurang PKP';
                }
                if ($d['variable_based_on_taxable_salary'] ?? 0) {
                    $catatan[] = 'dihitung dari tarif pajak';
                }
                $baris[] = [$grup, $d['salary_component'], $d['abbr'], $d['formula'] ?: number_format((float) $d['amount'], 0, ',', '.'), implode(', ', $catatan)];
            }
        }

        $this->table(['Grup', 'Komponen', 'Singkatan', 'Rumus / Jumlah', 'Catatan'], $baris);
    }

    /* ---------------------------------------------------------------------
     | 5. Karyawan contoh + Salary Structure Assignment
     |-------------------------------------------------------------------- */

    protected function karyawanContoh(): void
    {
        $this->info('5. Karyawan contoh dan penetapan struktur gaji');

        $ump = (float) $this->cfg['ump'];
        $mulai = $this->cfg['tahun'].'-01-01';

        foreach ($this->cfg['karyawan_contoh'] as $k) {
            if ($k['gaji_pokok'] < $ump) {
                $this->warn("  ! {$k['nama']}: gaji pokok di bawah UMP (".number_format($ump, 0, ',', '.').').');
            }

            $this->pastikanJabatan($k['jabatan']);
            $employee = $this->pastikanKaryawan($k);

            if (! $employee) {
                continue; // pratinjau
            }

            $this->tetapkanStruktur($employee, $k, $mulai);
        }

        $this->newLine();
    }

    protected function pastikanJabatan(string $jabatan): void
    {
        if ($this->ada('Designation', [['name', '=', $jabatan]])) {
            return;
        }

        $this->buat('Designation', ['designation_name' => $jabatan], $jabatan);
    }

    protected function pastikanKaryawan(array $k): ?string
    {
        $sudah = $this->ada('Employee', [['employee_name', '=', $k['nama']], ['company', '=', $this->company]], ['status']);

        if ($sudah) {
            $this->line("  = karyawan sudah ada: {$k['nama']} ({$sudah['name']})");

            return $sudah['name'];
        }

        [$depan, $belakang] = array_pad(explode(' ', $k['nama'], 2), 2, '');

        $data = [
            'naming_series' => 'HR-EMP-',
            'first_name' => $depan,
            'last_name' => $belakang,
            'gender' => $k['gender'],
            'date_of_birth' => $k['lahir'],
            'date_of_joining' => $k['masuk'],
            'company' => $this->company,
            'status' => 'Active',
            'designation' => $k['jabatan'],
            'holiday_list' => $this->holidayList,
        ];

        $dok = $this->buat('Employee', array_filter($data, fn ($v) => $v !== null), "{$k['nama']} - {$k['jabatan']}");

        return $dok['name'] ?? null;
    }

    protected function tetapkanStruktur(string $employee, array $k, string $mulai): void
    {
        $sudah = $this->ada('Salary Structure Assignment', [
            ['employee', '=', $employee], ['salary_structure', '=', $this->cfg['struktur']], ['docstatus', '<', 2],
        ], ['docstatus', 'base']);

        if ($sudah) {
            $this->line("    = penetapan sudah ada ({$sudah['name']}, gaji pokok ".number_format((float) $sudah['base'], 0, ',', '.').')');
            if ($sudah['docstatus'] == 0) {
                $this->submit('Salary Structure Assignment', $sudah['name']);
            }

            return;
        }

        $data = [
            'employee' => $employee,
            'salary_structure' => $this->cfg['struktur'],
            'company' => $this->company,
            'currency' => $this->cfg['currency'],
            'from_date' => $mulai,
            'base' => $k['gaji_pokok'],
            'variable' => $k['tunjangan_tetap'],
        ];

        if ($this->cfg['pph21']['aktif']) {
            $data['income_tax_slab'] = $this->namaSlab($k['ptkp'] ?? $this->cfg['pph21']['ptkp_default']);
        }

        if ($this->akunHutangGaji && $this->punyaField('Salary Structure Assignment', 'payroll_payable_account')) {
            $data['payroll_payable_account'] = $this->akunHutangGaji;
        }

        $dok = $this->buat('Salary Structure Assignment', $data,
            "$employee gaji pokok ".number_format($k['gaji_pokok'], 0, ',', '.').' + tetap '.number_format($k['tunjangan_tetap'], 0, ',', '.').", PTKP {$k['ptkp']}");

        if ($dok) {
            $this->submit('Salary Structure Assignment', $dok['name']);
        }
    }

    /* ---------------------------------------------------------------------
     | 6. Slip gaji draf bulan berjalan
     |-------------------------------------------------------------------- */

    protected function slipGajiContoh(): void
    {
        $awal = ($this->option('bulan') ? Carbon::createFromFormat('Y-m', $this->option('bulan')) : now())->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $this->info('6. Slip gaji draf '.$awal->translatedFormat('F Y').' (pembuktian perhitungan)');
        $hasil = [];

        foreach ($this->cfg['karyawan_contoh'] as $k) {
            $employee = $this->ada('Employee', [['employee_name', '=', $k['nama']], ['company', '=', $this->company]]);

            if (! $employee) {
                $this->line("  - [pratinjau] slip {$k['nama']} ".$awal->translatedFormat('F Y'));

                continue;
            }

            $sudah = $this->ada('Salary Slip', [
                ['employee', '=', $employee['name']], ['start_date', '=', $awal->toDateString()], ['docstatus', '<', 2],
            ], ['gross_pay', 'total_deduction', 'net_pay', 'docstatus']);

            if (! $sudah) {
                try {
                    $sudah = $this->buat('Salary Slip', [
                        'employee' => $employee['name'],
                        'company' => $this->company,
                        'posting_date' => now()->toDateString(),
                        'start_date' => $awal->toDateString(),
                        'end_date' => $akhir->toDateString(),
                        'payroll_frequency' => $this->cfg['frequency'],
                    ], "{$k['nama']} ".$awal->translatedFormat('F Y'));
                } catch (Throwable $e) {
                    $this->warn("  ! slip {$k['nama']} gagal: ".$e->getMessage());

                    continue;
                }
            }

            if ($sudah) {
                $sudah = $this->erp->getDocument('Salary Slip', $sudah['name']);
                $hasil[] = [
                    $k['nama'], $sudah['name'],
                    number_format((float) ($sudah['gross_pay'] ?? 0), 0, ',', '.'),
                    number_format((float) ($sudah['total_deduction'] ?? 0), 0, ',', '.'),
                    number_format((float) ($sudah['net_pay'] ?? 0), 0, ',', '.'),
                    $this->rincianSlip($sudah),
                ];
            }
        }

        if ($hasil) {
            $this->table(['Karyawan', 'Slip', 'Bruto', 'Potongan', 'Bersih', 'PPh 21 / BPJS Karyawan'], $hasil);
            $this->line('  Slip masih draf; ajukan lewat Proses Payroll (Payroll Entry) atau hapus bila hanya uji coba.');
        }
    }

    protected function rincianSlip(array $slip): string
    {
        $potongan = collect($slip['deductions'] ?? []);
        $ambil = fn (string $abbr) => number_format((float) ($potongan->firstWhere('abbr', $abbr)['amount'] ?? 0), 0, ',', '.');

        return 'PPh21 '.$ambil('PPH21').' / Kes '.$ambil('BKK').' JHT '.$ambil('JHTK').' JP '.$ambil('JPK');
    }
}
