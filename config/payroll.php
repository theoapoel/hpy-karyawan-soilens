<?php

/*
|--------------------------------------------------------------------------
| Payroll: struktur gaji karyawan Indonesia
|--------------------------------------------------------------------------
|
| Cetakan komponen gaji (pendapatan & potongan), tarif PPh 21, periode payroll,
| struktur gaji, dan karyawan contoh. Perintah `php artisan erp:payroll-siapkan`
| membaca berkas ini lalu menulis datanya ke ERP HPY. Slip gaji tetap dihitung
| oleh ERP HPY.
|
| Angka BPJS, PTKP, dan tarif PPh 21 mengikuti ketentuan yang berlaku 2026;
| periksa ulang tiap awal tahun (batas upah JP biasanya berubah tiap Maret).
|
| Rumus memakai variabel ERP HPY:
|   base          gaji pokok (Penetapan Struktur Gaji)
|   variable      tunjangan tetap lain per karyawan (Penetapan Struktur Gaji)
|   payment_days  hari dibayar pada periode
|   gross_pay     total pendapatan (hanya untuk potongan)
|   <SINGKATAN>   nilai komponen lain yang sudah dihitung sebelumnya
|
*/

$tahun = 2026;

// Tunjangan
$tunjanganJabatanPersen = 10;      // % dari gaji pokok
$transportHarian = 30000;          // Rp per hari dibayar
$makanHarian = 25000;              // Rp per hari dibayar
$lemburPembagiJam = 173;           // Kepmenaker 102/2004: upah sejam = 1/173 upah sebulan

// BPJS Kesehatan
$kesPerusahaanPersen = 4;
$kesKaryawanPersen = 1;
$kesUpahMaks = 12000000;

// BPJS Ketenagakerjaan (Jamsostek)
$jhtPerusahaanPersen = 3.7;
$jhtKaryawanPersen = 2;
$jpPerusahaanPersen = 2;
$jpKaryawanPersen = 1;
$jpUpahMaks = 10547400;
$jkkPersen = 0.24;                 // kelompok risiko I (0,24) s.d. V (1,74)
$jkmPersen = 0.3;

// Asuransi swasta tambahan
$asuransiAktif = true;
$asuransiNama = 'Asuransi Kesehatan Swasta';
$asuransiPremiPerusahaan = 150000;
$asuransiPremiKaryawan = 50000;

// PPh 21 metode gross (dipotong dari karyawan)
$pph21Aktif = true;
$biayaJabatanPersen = 5;
$biayaJabatanMaksBulan = 500000;
$ptkpDasar = 54000000;
$ptkpTambahan = 4500000;
$lapisan = [ // [persen, batas atas tahunan]; 0 = tanpa batas (Pasal 17 UU HPP)
    [5, 60000000],
    [15, 250000000],
    [25, 500000000],
    [30, 5000000000],
    [35, 0],
];

$angka = fn ($v): string => rtrim(rtrim(number_format((float) $v, 6, '.', ''), '0'), '.');
$persen = fn ($v): string => $angka((float) $v / 100);
$rupiah = fn ($v): string => 'Rp '.number_format((float) $v, 0, ',', '.');

// Upah dasar BPJS = gaji pokok + tunjangan jabatan + tunjangan tetap lain, dengan batas atas.
// Ditulis inline karena ERP HPY (ERPNext 15) tidak menyediakan komponen statistik
// pada saat mengevaluasi rumus potongan.
$ub = "(base * (1 + {$persen($tunjanganJabatanPersen)}) + variable)";
$ubk = "($ub if $ub <= {$angka($kesUpahMaks)} else {$angka($kesUpahMaks)})";
$ubp = "($ub if $ub <= {$angka($jpUpahMaks)} else {$angka($jpUpahMaks)})";

/*
| Setiap komponen: kunci = field Salary Component pada ERP HPY, ditambah
|   di_struktur  false = hanya dibuat sebagai komponen, diisi lewat
|                Gaji Tambahan (Additional Salary) bila ada.
| Urutan penting: komponen yang dirujuk rumus harus berada di atas.
*/
$pendapatan = [
    ['salary_component' => 'Gaji Pokok', 'salary_component_abbr' => 'GP',
        'formula' => 'base', 'depends_on_payment_days' => 1, 'is_tax_applicable' => 1,
        'description' => 'Gaji pokok bulanan; diprorata sesuai hari dibayar.'],

    ['salary_component' => 'Tunjangan Jabatan', 'salary_component_abbr' => 'TJ',
        'formula' => "base * {$persen($tunjanganJabatanPersen)}", 'depends_on_payment_days' => 1, 'is_tax_applicable' => 1,
        'description' => "Tunjangan tetap {$angka($tunjanganJabatanPersen)}% dari gaji pokok."],

    ['salary_component' => 'Tunjangan Tetap Lainnya', 'salary_component_abbr' => 'TT',
        'formula' => 'variable', 'depends_on_payment_days' => 1, 'is_tax_applicable' => 1,
        'description' => 'Diambil dari kolom "variable" pada Penetapan Struktur Gaji (mis. tunjangan keahlian/masa kerja).'],

    ['salary_component' => 'Tunjangan Transport', 'salary_component_abbr' => 'TR',
        'formula' => "payment_days * {$angka($transportHarian)}", 'is_tax_applicable' => 1,
        'description' => "{$rupiah($transportHarian)} per hari kerja yang dibayar."],

    ['salary_component' => 'Tunjangan Makan', 'salary_component_abbr' => 'MK',
        'formula' => "payment_days * {$angka($makanHarian)}", 'is_tax_applicable' => 1,
        'description' => "{$rupiah($makanHarian)} per hari kerja yang dibayar."],

    // Komponen tidak tetap: dibuat, tetapi diisi lewat Gaji Tambahan (Additional Salary).
    ['salary_component' => 'Lembur', 'salary_component_abbr' => 'LB', 'di_struktur' => false,
        'amount' => 0, 'is_tax_applicable' => 1,
        'description' => "Upah lembur = jam lembur x pengali x (upah sebulan / {$lemburPembagiJam}). Isi lewat Gaji Tambahan."],

    ['salary_component' => 'Tunjangan Hari Raya (THR)', 'salary_component_abbr' => 'THR', 'di_struktur' => false,
        'amount' => 0, 'is_tax_applicable' => 1, 'deduct_full_tax_on_selected_payroll_date' => 1,
        'description' => 'Satu bulan upah (masa kerja >= 12 bulan) atau proporsional. Isi lewat Gaji Tambahan; PPh 21 dipotong penuh di bulan pembayaran.'],

    ['salary_component' => 'Bonus', 'salary_component_abbr' => 'BNS', 'di_struktur' => false,
        'amount' => 0, 'is_tax_applicable' => 1, 'deduct_full_tax_on_selected_payroll_date' => 1,
        'description' => 'Bonus/insentif tidak tetap. Isi lewat Gaji Tambahan.'],

    ['salary_component' => 'Rapel', 'salary_component_abbr' => 'RPL', 'di_struktur' => false,
        'amount' => 0, 'is_tax_applicable' => 1,
        'description' => 'Koreksi/kekurangan gaji periode sebelumnya. Isi lewat Gaji Tambahan.'],

    // Iuran ditanggung perusahaan yang menambah penghasilan bruto PPh 21 (BPJS Kesehatan, JKK, JKM).
    ['salary_component' => 'BPJS Kesehatan (Perusahaan)', 'salary_component_abbr' => 'BKP',
        'formula' => "$ubk * {$persen($kesPerusahaanPersen)}", 'is_tax_applicable' => 1,
        'description' => "{$angka($kesPerusahaanPersen)}% ditanggung perusahaan; masuk bruto PPh 21 dan disetor kembali pada potongan."],

    ['salary_component' => 'BPJS JKK (Perusahaan)', 'salary_component_abbr' => 'JKK',
        'formula' => "$ub * {$persen($jkkPersen)}", 'is_tax_applicable' => 1,
        'description' => "Jaminan Kecelakaan Kerja {$angka($jkkPersen)}% (kelompok risiko I 0,24% s.d. V 1,74%)."],

    ['salary_component' => 'BPJS JKM (Perusahaan)', 'salary_component_abbr' => 'JKM',
        'formula' => "$ub * {$persen($jkmPersen)}", 'is_tax_applicable' => 1,
        'description' => "Jaminan Kematian {$angka($jkmPersen)}% ditanggung perusahaan."],

];

if ($asuransiAktif) {
    $pendapatan[] = ['salary_component' => "$asuransiNama (Perusahaan)", 'salary_component_abbr' => 'ASP',
        'amount' => $asuransiPremiPerusahaan, 'is_tax_applicable' => 1,
        'description' => 'Premi asuransi swasta ditanggung perusahaan; masuk bruto PPh 21 dan disetor kembali pada potongan.'];
}

$potongan = [
    ['salary_component' => 'BPJS Kesehatan (Karyawan)', 'salary_component_abbr' => 'BKK',
        'formula' => "$ubk * {$persen($kesKaryawanPersen)}",
        'description' => "{$angka($kesKaryawanPersen)}% dipotong dari karyawan (tidak mengurangi PPh 21)."],

    ['salary_component' => 'BPJS JHT (Karyawan)', 'salary_component_abbr' => 'JHTK',
        'formula' => "$ub * {$persen($jhtKaryawanPersen)}", 'exempted_from_income_tax' => 1,
        'description' => "{$angka($jhtKaryawanPersen)}% dipotong dari karyawan; mengurangi penghasilan kena pajak. Bagian perusahaan {$angka($jhtPerusahaanPersen)}% disetor di luar slip."],

    ['salary_component' => 'BPJS JP (Karyawan)', 'salary_component_abbr' => 'JPK',
        'formula' => "$ubp * {$persen($jpKaryawanPersen)}", 'exempted_from_income_tax' => 1,
        'description' => "{$angka($jpKaryawanPersen)}% dipotong dari karyawan; mengurangi penghasilan kena pajak. Bagian perusahaan {$angka($jpPerusahaanPersen)}% disetor di luar slip."],

    // Setoran kembali iuran perusahaan agar gaji bersih tidak berubah.
    ['salary_component' => 'Setoran BPJS Kesehatan (Perusahaan)', 'salary_component_abbr' => 'BKPS',
        'formula' => 'BKP',
        'description' => 'Menyetor iuran BPJS Kesehatan bagian perusahaan; menetralkan komponen pendapatannya.'],

    ['salary_component' => 'Setoran BPJS JKK (Perusahaan)', 'salary_component_abbr' => 'JKKS',
        'formula' => 'JKK',
        'description' => 'Menyetor iuran JKK bagian perusahaan; menetralkan komponen pendapatannya.'],

    ['salary_component' => 'Setoran BPJS JKM (Perusahaan)', 'salary_component_abbr' => 'JKMS',
        'formula' => 'JKM',
        'description' => 'Menyetor iuran JKM bagian perusahaan; menetralkan komponen pendapatannya.'],
];

if ($asuransiAktif) {
    $potongan[] = ['salary_component' => "$asuransiNama (Karyawan)", 'salary_component_abbr' => 'ASK',
        'amount' => $asuransiPremiKaryawan,
        'description' => 'Premi asuransi swasta bagian karyawan.'];
    $potongan[] = ['salary_component' => "Setoran $asuransiNama (Perusahaan)", 'salary_component_abbr' => 'ASPS',
        'formula' => 'ASP',
        'description' => 'Menyetor premi asuransi bagian perusahaan; menetralkan komponen pendapatannya.'];
}

if ($pph21Aktif) {
    $bj = "gross_pay * {$persen($biayaJabatanPersen)}";
    $potongan[] = ['salary_component' => 'Biaya Jabatan', 'salary_component_abbr' => 'BJ',
        'formula' => "$bj if $bj <= {$angka($biayaJabatanMaksBulan)} else {$angka($biayaJabatanMaksBulan)}",
        'do_not_include_in_total' => 1, 'exempted_from_income_tax' => 1,
        'description' => "Pengurang PKP {$angka($biayaJabatanPersen)}% dari bruto, maks. {$rupiah($biayaJabatanMaksBulan)} per bulan. Tidak memotong gaji bersih."];

    $potongan[] = ['salary_component' => 'PPh 21', 'salary_component_abbr' => 'PPH21',
        'variable_based_on_taxable_salary' => 1, 'is_income_tax_component' => 1,
        'description' => 'Dihitung ERP HPY dari lapisan tarif (Income Tax Slab) sesuai status PTKP pada Penetapan Struktur Gaji.'];
}

$potongan[] = ['salary_component' => 'Potongan Keterlambatan', 'salary_component_abbr' => 'PTA', 'di_struktur' => false,
    'amount' => 0, 'description' => 'Isi lewat Gaji Tambahan bila ada.'];
$potongan[] = ['salary_component' => 'Kasbon', 'salary_component_abbr' => 'KSB', 'di_struktur' => false,
    'amount' => 0, 'description' => 'Angsuran kasbon di luar modul Pinjaman Karyawan. Isi lewat Gaji Tambahan.'];
$potongan[] = ['salary_component' => 'Potongan Lain-lain', 'salary_component_abbr' => 'PTL', 'di_struktur' => false,
    'amount' => 0, 'description' => 'Isi lewat Gaji Tambahan bila ada.'];

// Status PTKP (PMK 101/2016): TK/n = dasar + n tanggungan; K/n = dasar + kawin + n tanggungan.
$ptkp = [];
foreach (['TK' => 0, 'K' => 1] as $status => $kawin) {
    for ($n = 0; $n <= 3; $n++) {
        $ptkp["$status/$n"] = $ptkpDasar + ($kawin + $n) * $ptkpTambahan;
    }
}

return [

    // null = pakai Company pertama yang ada di ERP HPY.
    'company' => null,
    'currency' => 'IDR',
    'frequency' => 'Monthly',
    'tahun' => $tahun,
    'struktur' => "Struktur Gaji Karyawan Tetap $tahun",
    'periode' => "Periode Payroll $tahun",
    'ump' => 5396761,
    // Print Format slip gaji di ERP HPY (dipasang oleh erp:payroll-format-cetak).
    'format_cetak' => 'Slip Gaji HPY', // UMP DKI Jakarta; gaji pokok karyawan contoh tidak boleh di bawah ini.

    // Libur nasional Indonesia (untuk Holiday List bila belum ada). Tanggal hijriah
    // mengikuti perkiraan; sesuaikan dengan SKB 3 Menteri tahun berjalan.
    'libur_nasional' => [
        "$tahun-01-01" => 'Tahun Baru Masehi',
        "$tahun-01-16" => 'Isra Mikraj Nabi Muhammad SAW',
        "$tahun-02-17" => 'Tahun Baru Imlek',
        "$tahun-03-19" => 'Hari Suci Nyepi',
        "$tahun-03-20" => 'Idul Fitri 1447 H',
        "$tahun-03-21" => 'Idul Fitri 1447 H',
        "$tahun-04-03" => 'Wafat Isa Almasih',
        "$tahun-04-05" => 'Hari Paskah',
        "$tahun-05-01" => 'Hari Buruh Internasional',
        "$tahun-05-14" => 'Kenaikan Isa Almasih',
        "$tahun-05-27" => 'Idul Adha 1447 H',
        "$tahun-05-31" => 'Hari Raya Waisak',
        "$tahun-06-01" => 'Hari Lahir Pancasila',
        "$tahun-06-16" => 'Tahun Baru Islam 1448 H',
        "$tahun-08-17" => 'Hari Kemerdekaan RI',
        "$tahun-08-25" => 'Maulid Nabi Muhammad SAW',
        "$tahun-12-25" => 'Hari Raya Natal',
    ],

    /*
    | Akun buku besar per komponen (untuk jurnal akrual gaji saat slip diajukan
    | lewat Payroll Entry). Nama akun tanpa akhiran singkatan perusahaan;
    | perintah menambahkannya sendiri. Akun pada 'akun_buat' dibuat bila belum
    | ada, di bawah grup yang sama dengan Hutang Gaji.
    */
    'akun_komponen' => [
        'pendapatan' => '5120.001 - Biaya Gaji Staff & Karyawan Tetap',
        'pendapatan_perusahaan' => '5120.007 - Biaya Gaji & Kesejahteraan Lainnya', // komponen "(Perusahaan)"
        'potongan' => 'Hutang Gaji',
        'per_singkatan' => [
            'BKK' => 'Hutang BPJS', 'JHTK' => 'Hutang BPJS', 'JPK' => 'Hutang BPJS',
            'BKPS' => 'Hutang BPJS', 'JKKS' => 'Hutang BPJS', 'JKMS' => 'Hutang BPJS',
            'ASK' => 'Hutang Asuransi Karyawan', 'ASPS' => 'Hutang Asuransi Karyawan',
            'PPH21' => '2141.000 - Hutang Pajak', 'BJ' => '2141.000 - Hutang Pajak',
        ],
    ],
    'akun_buat' => ['Hutang BPJS', 'Hutang Asuransi Karyawan'],

    'pph21' => [
        'aktif' => $pph21Aktif,
        'ptkp' => $ptkp,
        'ptkp_default' => 'TK/0',
        'lapisan' => $lapisan,
        'nama_slab' => "PPh 21 $tahun",
    ],

    'komponen' => [
        'earnings' => $pendapatan,
        'deductions' => $potongan,
    ],

    /*
    | Transaksi contoh per bulan (dipasang oleh erp:payroll-contoh --bulan=YYYY-MM).
    | Jenis: gaji_tambahan (Additional Salary), insentif (Employee Incentive),
    | bonus_retensi (Retention Bonus). Pinjaman/kasbon dicatat sebagai Gaji Tambahan
    | berulang (angsuran per bulan) karena modul Loan tidak tersedia di semua server.
    |   karyawan = nama lengkap karyawan contoh; angsuran = jumlah bulan (berulang).
    */
    'transaksi_contoh' => [
        ['jenis' => 'gaji_tambahan', 'karyawan' => 'Budi Santoso', 'komponen' => 'Lembur', 'jumlah' => 1820809,
            'keterangan' => 'Lembur 12 jam x 1,5 x (Rp 17.500.000 / 173)'],
        ['jenis' => 'gaji_tambahan', 'karyawan' => 'Agus Wijaya', 'komponen' => 'Lembur', 'jumlah' => 513295,
            'keterangan' => 'Lembur 8 jam x 1,5 x (Rp 7.400.000 / 173)'],
        ['jenis' => 'gaji_tambahan', 'karyawan' => 'Andi Pratama', 'komponen' => 'Bonus', 'jumlah' => 2500000,
            'pajak_penuh' => true, 'keterangan' => 'Bonus pencapaian penjualan kuartal'],
        ['jenis' => 'gaji_tambahan', 'karyawan' => 'Siti Rahayu', 'komponen' => 'Rapel', 'jumlah' => 350000,
            'keterangan' => 'Rapel kekurangan tunjangan bulan lalu'],
        ['jenis' => 'gaji_tambahan', 'karyawan' => 'Dewi Lestari', 'komponen' => 'Potongan Keterlambatan', 'jumlah' => 75000,
            'keterangan' => 'Terlambat 3 kali'],
        ['jenis' => 'gaji_tambahan', 'karyawan' => 'Budi Santoso', 'komponen' => 'Potongan Lain-lain', 'jumlah' => 100000,
            'keterangan' => 'Iuran koperasi karyawan'],
        // Pinjaman: dipotong tiap bulan mulai bulan ini selama n angsuran.
        ['jenis' => 'gaji_tambahan', 'karyawan' => 'Rudi Hartono', 'komponen' => 'Kasbon', 'jumlah' => 500000, 'angsuran' => 6,
            'keterangan' => 'Pinjaman Rp 3.000.000, angsuran 6 x Rp 500.000'],
        ['jenis' => 'gaji_tambahan', 'karyawan' => 'Agus Wijaya', 'komponen' => 'Kasbon', 'jumlah' => 400000, 'angsuran' => 4,
            'keterangan' => 'Pinjaman Rp 1.600.000, angsuran 4 x Rp 400.000'],
        ['jenis' => 'insentif', 'karyawan' => 'Siti Rahayu', 'komponen' => 'Bonus', 'jumlah' => 750000],
        ['jenis' => 'bonus_retensi', 'karyawan' => 'Dewi Lestari', 'komponen' => 'Bonus', 'jumlah' => 1000000],
    ],

    /*
    | Karyawan contoh dengan gaji berbeda. Dibuat bila belum ada (dicocokkan
    | lewat nama lengkap + perusahaan), lalu ditetapkan ke struktur gaji.
    |   gaji_pokok -> base, tunjangan_tetap -> variable, ptkp -> Income Tax Slab
    */
    'karyawan_contoh' => [
        ['nama' => 'Budi Santoso', 'gender' => 'Male', 'lahir' => '1984-03-12', 'masuk' => '2018-01-08',
            'jabatan' => 'Manajer Produksi', 'gaji_pokok' => 15000000, 'tunjangan_tetap' => 1000000, 'ptkp' => 'K/2'],
        ['nama' => 'Andi Pratama', 'gender' => 'Male', 'lahir' => '1988-07-21', 'masuk' => '2019-06-03',
            'jabatan' => 'Kepala Penjualan', 'gaji_pokok' => 12000000, 'tunjangan_tetap' => 500000, 'ptkp' => 'K/3'],
        ['nama' => 'Siti Rahayu', 'gender' => 'Female', 'lahir' => '1992-11-05', 'masuk' => '2020-02-17',
            'jabatan' => 'Staf Keuangan', 'gaji_pokok' => 8500000, 'tunjangan_tetap' => 0, 'ptkp' => 'TK/0'],
        ['nama' => 'Agus Wijaya', 'gender' => 'Male', 'lahir' => '1990-01-30', 'masuk' => '2021-09-01',
            'jabatan' => 'Supervisor Gudang', 'gaji_pokok' => 6500000, 'tunjangan_tetap' => 250000, 'ptkp' => 'K/1'],
        ['nama' => 'Dewi Lestari', 'gender' => 'Female', 'lahir' => '1995-04-18', 'masuk' => '2022-03-14',
            'jabatan' => 'Admin HR', 'gaji_pokok' => 5750000, 'tunjangan_tetap' => 0, 'ptkp' => 'K/0'],
        ['nama' => 'Rudi Hartono', 'gender' => 'Male', 'lahir' => '1998-09-09', 'masuk' => '2024-01-15',
            'jabatan' => 'Operator Produksi', 'gaji_pokok' => 5400000, 'tunjangan_tetap' => 0, 'ptkp' => 'TK/0'],
    ],

];
