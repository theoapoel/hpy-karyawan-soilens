<?php

namespace App\Support;

use App\Services\Erp\LaporanKehadiranService as Laporan;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Berkas Excel laporan kehadiran (sebulan penuh atau rentang tanggal): lembar Matriks, Ringkasan, dan Rincian.
 */
class LaporanKehadiranExcel
{
    /** Warna sel per status: [isi, teks]. */
    protected const WARNA = [
        'Present' => ['E6F4EA', '188038'],
        'Work From Home' => ['F3E8FD', '8430CE'],
        'Half Day' => ['FEF3E2', 'B35900'],
        'On Leave' => ['E8F0FE', '1A73E8'],
        'Absent' => ['FCE8E6', 'D93025'],
        'Holiday' => ['F1F3F4', '5F6368'],
        'Weekend' => ['F8F9FA', 'BDC1C6'],
        'Unmarked' => ['FFFFFF', 'BDC1C6'],
        'Inactive' => ['F8F9FA', 'BDC1C6'],
    ];

    protected const TEPI = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DADCE0']];

    public function buat(array $laporan): Xlsx
    {
        $buku = new Spreadsheet();
        $buku->getProperties()
            ->setCreator(config('app.name'))
            ->setTitle('Laporan Kehadiran '.$laporan['periode']);

        $this->lembarMatriks($buku->getActiveSheet(), $laporan);
        $this->lembarRingkasan($buku->createSheet(), $laporan);
        $this->lembarRincian($buku->createSheet(), $laporan);

        $buku->setActiveSheetIndex(0);

        return new Xlsx($buku);
    }

    public function namaBerkas(array $laporan): string
    {
        $akhiran = $laporan['filter']['employee'] ?: ($laporan['filter']['department'] ? preg_replace('/[^A-Za-z0-9]+/', '-', $laporan['filter']['department']) : 'Semua');
        if (! empty($laporan['filter']['sumber'])) {
            $akhiran .= $laporan['filter']['sumber'] === 'mesin' ? '-Mesin' : '-SelainMesin';
        }

        // Rentang bebas (bukan sebulan penuh) memakai tanggal awal dan akhir pada nama berkas.
        if (! ($laporan['sebulan_penuh'] ?? true)) {
            return sprintf('Laporan-Kehadiran-%s_sd_%s-%s.xlsx', $laporan['awal'], $laporan['akhir'], $akhiran);
        }

        return sprintf('Laporan-Kehadiran-%04d-%02d-%s.xlsx', $laporan['tahun'], $laporan['bulan'], $akhiran);
    }

    /* ---------------------------------------------------------------------
     | Lembar 1: Matriks
     |-------------------------------------------------------------------- */

    protected function lembarMatriks(Worksheet $lembar, array $laporan): void
    {
        $lembar->setTitle('Matriks');

        $hari = $laporan['hari'];
        $jumlahHari = count($hari);
        $kolomTotal = ['Hadir', 'WFH', '½ Hari', 'Cuti', 'Tidak Hadir', 'Belum Tercatat', 'Libur', 'Terlambat', 'Pulang Awal', 'Jam Kerja', '% Kehadiran'];
        $kolomAwalTanggal = 5; // A=No, B=ID, C=Nama, D=Departemen
        $kolomAkhirTanggal = $kolomAwalTanggal + $jumlahHari - 1;
        $kolomTerakhir = $kolomAkhirTanggal + count($kolomTotal);
        $hurufTerakhir = Coordinate::stringFromColumnIndex($kolomTerakhir);

        $this->judul($lembar, $laporan, $hurufTerakhir, ($laporan['sebulan_penuh'] ?? true) ? 'Laporan Kehadiran Bulanan' : 'Laporan Kehadiran');

        // Baris 4-5: kepala tabel (dua baris: tanggal dan nama hari).
        $kepala = ['No', 'ID', 'Nama Karyawan', 'Departemen'];

        foreach ($kepala as $i => $teks) {
            $huruf = Coordinate::stringFromColumnIndex($i + 1);
            $lembar->setCellValue("{$huruf}4", $teks);
            $lembar->mergeCells("{$huruf}4:{$huruf}5");
        }

        foreach ($hari as $i => $h) {
            $huruf = Coordinate::stringFromColumnIndex($kolomAwalTanggal + $i);
            // Rentang lintas bulan: kepala kolom "tanggal/bulan" (teks, agar tidak dibaca sebagai tanggal/pecahan).
            if ($laporan['lintas_bulan'] ?? false) {
                $lembar->setCellValueExplicit("{$huruf}4", $h['label'] ?? (string) $h['hari'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            } else {
                $lembar->setCellValue("{$huruf}4", $h['hari']);
            }

            $lembar->setCellValue("{$huruf}5", $h['singkat']);
            $lembar->getColumnDimension($huruf)->setWidth(($laporan['lintas_bulan'] ?? false) ? 5.6 : 4.2);

            if ($h['akhir_pekan'] || $h['libur']) {
                $lembar->getStyle("{$huruf}4:{$huruf}5")->getFont()->getColor()->setRGB($h['libur'] ? 'D93025' : '9AA0A6');
            }

            if ($h['libur']) {
                $lembar->getComment("{$huruf}4")->getText()->createTextRun($h['libur']);
            }
        }

        foreach ($kolomTotal as $i => $teks) {
            $huruf = Coordinate::stringFromColumnIndex($kolomAkhirTanggal + 1 + $i);
            $lembar->setCellValue("{$huruf}4", $teks);
            $lembar->mergeCells("{$huruf}4:{$huruf}5");
            $lembar->getColumnDimension($huruf)->setWidth(9);
        }

        $this->gayaKepala($lembar, "A4:{$hurufTerakhir}5");
        $lembar->getRowDimension(4)->setRowHeight(18);
        $lembar->getRowDimension(5)->setRowHeight(14);

        // Isi.
        $baris = 6;

        foreach ($laporan['baris'] as $no => $b) {
            $t = $b['total'];

            $lembar->setCellValue("A{$baris}", $no + 1);
            $lembar->setCellValueExplicit("B{$baris}", $b['id'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $lembar->setCellValue("C{$baris}", $b['nama']);
            $lembar->setCellValue("D{$baris}", $b['departemen'] ?? '');

            foreach ($hari as $i => $h) {
                $sel = $b['sel'][$h['tanggal']];
                $huruf = Coordinate::stringFromColumnIndex($kolomAwalTanggal + $i);
                $alamat = "{$huruf}{$baris}";

                $kode = $sel['kode'];

                if ($sel['terlambat']) {
                    $kode .= '*';
                }

                if ($sel['pulang_awal']) {
                    $kode .= '^';
                }

                $lembar->setCellValue($alamat, $kode);
                $this->warnaiSel($lembar, $alamat, $sel['status']);

                $catatan = array_filter([
                    $sel['masuk'] ? 'Masuk '.$sel['masuk'] : null,
                    $sel['pulang'] ? 'Pulang '.$sel['pulang'] : null,
                    $sel['jam'] > 0 ? number_format($sel['jam'], 1, ',', '.').' jam' : null,
                    $sel['jenis_cuti'],
                    $sel['keterangan'],
                ]);

                if ($catatan && $sel['nomor']) {
                    $lembar->getComment($alamat)->getText()->createTextRun(implode("\n", $catatan));
                }
            }

            $nilai = [
                $t['hadir'], $t['wfh'], $t['setengah'], $t['cuti'], $t['absen'], $t['belum'], $t['libur'],
                $t['terlambat'], $t['pulang_awal'], $t['jam'], $t['persen'] !== null ? $t['persen'] / 100 : null,
            ];

            foreach ($nilai as $i => $v) {
                $huruf = Coordinate::stringFromColumnIndex($kolomAkhirTanggal + 1 + $i);
                $lembar->setCellValue("{$huruf}{$baris}", $v);
            }

            $baris++;
        }

        $barisAkhirData = $baris - 1;

        // Baris total per hari.
        $lembar->setCellValue("A{$baris}", 'Hadir per hari');
        $lembar->mergeCells("A{$baris}:D{$baris}");

        foreach ($laporan['harian'] as $i => $d) {
            $huruf = Coordinate::stringFromColumnIndex($kolomAwalTanggal + $i);
            $lembar->setCellValue("{$huruf}{$baris}", $d['hadir'] + $d['wfh'] + $d['setengah'] ?: null);
        }

        $r = $laporan['rekap'];
        $totalRekap = [
            $r['hadir'], $r['wfh'], $r['setengah'], $r['cuti'], $r['absen'], $r['belum'], $r['libur'],
            $r['terlambat'], $r['pulang_awal'], $r['jam'], $r['persen'] !== null ? $r['persen'] / 100 : null,
        ];

        foreach ($totalRekap as $i => $v) {
            $huruf = Coordinate::stringFromColumnIndex($kolomAkhirTanggal + 1 + $i);
            $lembar->setCellValue("{$huruf}{$baris}", $v);
        }

        $lembar->getStyle("A{$baris}:{$hurufTerakhir}{$baris}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F3F4']],
        ]);

        // Gaya umum area data.
        $awalTanggal = Coordinate::stringFromColumnIndex($kolomAwalTanggal);
        $akhirTanggal = Coordinate::stringFromColumnIndex($kolomAkhirTanggal);
        $awalTotal = Coordinate::stringFromColumnIndex($kolomAkhirTanggal + 1);

        $lembar->getStyle("A6:{$hurufTerakhir}{$baris}")->getBorders()->getAllBorders()->applyFromArray(self::TEPI);
        $lembar->getStyle("A6:A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $lembar->getStyle("{$awalTanggal}6:{$akhirTanggal}{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $lembar->getStyle("{$awalTanggal}6:{$akhirTanggal}{$barisAkhirData}")->getFont()->setBold(true)->setSize(9);
        $lembar->getStyle("{$awalTotal}6:{$hurufTerakhir}{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $kolomJam = Coordinate::stringFromColumnIndex($kolomTerakhir - 1);
        $lembar->getStyle("{$kolomJam}6:{$kolomJam}{$baris}")->getNumberFormat()->setFormatCode('#,##0.0');
        $lembar->getStyle("{$hurufTerakhir}6:{$hurufTerakhir}{$baris}")->getNumberFormat()->setFormatCode('0.0%');

        $lembar->getColumnDimension('A')->setWidth(5);
        $lembar->getColumnDimension('B')->setWidth(14);
        $lembar->getColumnDimension('C')->setWidth(28);
        $lembar->getColumnDimension('D')->setWidth(18);

        $lembar->freezePane("{$awalTanggal}6");
        $lembar->setAutoFilter("A5:{$hurufTerakhir}{$barisAkhirData}");

        // Keterangan.
        $baris += 2;
        $lembar->setCellValue("A{$baris}", 'Keterangan');
        $lembar->getStyle("A{$baris}")->getFont()->setBold(true);
        $baris++;

        foreach (Laporan::URUTAN_LEGENDA as $st) {
            $lembar->setCellValue("A{$baris}", Laporan::kode($st));
            $this->warnaiSel($lembar, "A{$baris}", $st);
            $lembar->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $lembar->setCellValue("B{$baris}", Laporan::label($st));
            $baris++;
        }

        $lembar->setCellValue("A{$baris}", '*');
        $lembar->setCellValue("B{$baris}", 'Terlambat masuk (mis. H*)');
        $baris++;
        $lembar->setCellValue("A{$baris}", '^');
        $lembar->setCellValue("B{$baris}", 'Pulang lebih awal (mis. H^)');
        $baris++;
        $lembar->setCellValue("B{$baris}", 'Sel kosong pada akhir pekan/hari libur berarti tidak ada catatan; sel bergaris berarti karyawan belum/tidak lagi bekerja.');
        $baris++;
        $lembar->setCellValue("B{$baris}", '% Kehadiran = (Hadir + WFH + ½ × Setengah Hari) ÷ hari kerja efektif (hadir, cuti, tidak hadir, belum tercatat).');

        $this->aturCetak($lembar, $hurufTerakhir);
    }

    /* ---------------------------------------------------------------------
     | Lembar 2: Ringkasan
     |-------------------------------------------------------------------- */

    protected function lembarRingkasan(Worksheet $lembar, array $laporan): void
    {
        $lembar->setTitle('Ringkasan');

        $jenisCuti = $laporan['jenis_cuti'];
        $kepala = array_merge(
            ['No', 'ID', 'Nama Karyawan', 'Departemen', 'Jabatan', 'Hari Kerja', 'Hadir', 'WFH', '½ Hari', 'Cuti', 'Tidak Hadir', 'Belum Tercatat', 'Libur', 'Terlambat', 'Pulang Awal', 'Jam Kerja', '% Kehadiran'],
            array_map(fn ($jc) => 'Cuti: '.$jc, $jenisCuti),
        );
        $hurufTerakhir = Coordinate::stringFromColumnIndex(count($kepala));

        $this->judul($lembar, $laporan, $hurufTerakhir, 'Ringkasan Kehadiran');
        $lembar->fromArray($kepala, null, 'A4');
        $this->gayaKepala($lembar, "A4:{$hurufTerakhir}4");
        $lembar->getRowDimension(4)->setRowHeight(30);
        $lembar->getStyle("A4:{$hurufTerakhir}4")->getAlignment()->setWrapText(true);

        $baris = 5;

        foreach ($laporan['baris'] as $no => $b) {
            $t = $b['total'];
            $nilai = array_merge(
                [
                    $no + 1, $b['id'], $b['nama'], $b['departemen'] ?? '', $b['jabatan'] ?? '',
                    $t['hari_kerja'], $t['hadir'], $t['wfh'], $t['setengah'], $t['cuti'], $t['absen'], $t['belum'], $t['libur'],
                    $t['terlambat'], $t['pulang_awal'], $t['jam'], $t['persen'] !== null ? $t['persen'] / 100 : null,
                ],
                array_map(fn ($jc) => $b['cuti_per_jenis'][$jc] ?? null, $jenisCuti),
            );

            $lembar->fromArray($nilai, null, "A{$baris}");
            $lembar->setCellValueExplicit("B{$baris}", $b['id'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $baris++;
        }

        $r = $laporan['rekap'];
        $lembar->setCellValue("A{$baris}", 'Total');
        $lembar->mergeCells("A{$baris}:E{$baris}");
        $lembar->fromArray([
            $r['hari_kerja'], $r['hadir'], $r['wfh'], $r['setengah'], $r['cuti'], $r['absen'], $r['belum'], $r['libur'],
            $r['terlambat'], $r['pulang_awal'], $r['jam'], $r['persen'] !== null ? $r['persen'] / 100 : null,
        ], null, "F{$baris}");

        foreach ($jenisCuti as $i => $jc) {
            $huruf = Coordinate::stringFromColumnIndex(18 + $i);
            $lembar->setCellValue("{$huruf}{$baris}", collect($laporan['baris'])->sum(fn ($b) => $b['cuti_per_jenis'][$jc] ?? 0));
        }

        $lembar->getStyle("A{$baris}:{$hurufTerakhir}{$baris}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F3F4']],
        ]);

        $lembar->getStyle("A5:{$hurufTerakhir}{$baris}")->getBorders()->getAllBorders()->applyFromArray(self::TEPI);
        $lembar->getStyle("F5:{$hurufTerakhir}{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $lembar->getStyle("P5:P{$baris}")->getNumberFormat()->setFormatCode('#,##0.0');
        $lembar->getStyle("Q5:Q{$baris}")->getNumberFormat()->setFormatCode('0.0%');

        // Sorot persentase rendah.
        for ($i = 5; $i < $baris; $i++) {
            $persen = $lembar->getCell("Q{$i}")->getValue();

            if ($persen !== null && $persen < 0.8) {
                $lembar->getStyle("Q{$i}")->getFont()->getColor()->setRGB('D93025');
                $lembar->getStyle("Q{$i}")->getFont()->setBold(true);
            }
        }

        foreach (['A' => 5, 'B' => 14, 'C' => 28, 'D' => 18, 'E' => 18] as $huruf => $lebar) {
            $lembar->getColumnDimension($huruf)->setWidth($lebar);
        }

        for ($k = 6; $k <= count($kepala); $k++) {
            $lembar->getColumnDimension(Coordinate::stringFromColumnIndex($k))->setWidth(11);
        }

        $lembar->freezePane('D5');
        $lembar->setAutoFilter("A4:{$hurufTerakhir}".($baris - 1));
        $this->aturCetak($lembar, $hurufTerakhir);
    }

    /* ---------------------------------------------------------------------
     | Lembar 3: Rincian per catatan
     |-------------------------------------------------------------------- */

    protected function lembarRincian(Worksheet $lembar, array $laporan): void
    {
        $lembar->setTitle('Rincian');

        $kepala = ['Tanggal', 'Hari', 'ID', 'Nama Karyawan', 'Departemen', 'Status', 'Kode', 'Masuk', 'Pulang', 'Jam Kerja', 'Terlambat', 'Pulang Awal', 'Jenis Cuti', 'Shift', 'Keterangan', 'No. Dokumen'];
        $hurufTerakhir = Coordinate::stringFromColumnIndex(count($kepala));

        $this->judul($lembar, $laporan, $hurufTerakhir, 'Rincian Kehadiran Harian');
        $lembar->fromArray($kepala, null, 'A4');
        $this->gayaKepala($lembar, "A4:{$hurufTerakhir}4");

        $baris = 5;

        foreach ($laporan['baris'] as $b) {
            foreach ($laporan['hari'] as $h) {
                $sel = $b['sel'][$h['tanggal']];

                // Hanya hari yang bermakna: ada catatan, hari libur, atau hari kerja tanpa catatan.
                if (! $sel['status'] || in_array($sel['status'], ['Weekend', 'Inactive'], true)) {
                    continue;
                }

                $lembar->fromArray([
                    Carbon::parse($h['tanggal'])->format('d/m/Y'), $h['singkat'], $b['id'], $b['nama'], $b['departemen'] ?? '',
                    Laporan::label($sel['status']), $sel['kode'], $sel['masuk'] ?? '', $sel['pulang'] ?? '',
                    $sel['jam'] > 0 ? $sel['jam'] : null, $sel['terlambat'] ? 'Ya' : '', $sel['pulang_awal'] ? 'Ya' : '',
                    $sel['jenis_cuti'] ?? '', $sel['shift'] ?? '', $sel['keterangan'] ?? '', $sel['nomor'] ?? '',
                ], null, "A{$baris}");

                $lembar->setCellValueExplicit("C{$baris}", $b['id'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $this->warnaiSel($lembar, "G{$baris}", $sel['status']);
                $lembar->getStyle("G{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }

        if ($baris > 5) {
            $lembar->getStyle("A5:{$hurufTerakhir}".($baris - 1))->getBorders()->getAllBorders()->applyFromArray(self::TEPI);
            $lembar->getStyle('J5:J'.($baris - 1))->getNumberFormat()->setFormatCode('#,##0.0');
            $lembar->setAutoFilter("A4:{$hurufTerakhir}".($baris - 1));
        }

        foreach (['A' => 12, 'B' => 6, 'C' => 14, 'D' => 28, 'E' => 18, 'F' => 16, 'G' => 6, 'H' => 8, 'I' => 8, 'J' => 10, 'K' => 10, 'L' => 11, 'M' => 18, 'N' => 14, 'O' => 28, 'P' => 20] as $huruf => $lebar) {
            $lembar->getColumnDimension($huruf)->setWidth($lebar);
        }

        $lembar->freezePane('A5');
        $this->aturCetak($lembar, $hurufTerakhir);
    }

    /* ---------------------------------------------------------------------
     | Pembantu gaya
     |-------------------------------------------------------------------- */

    protected function judul(Worksheet $lembar, array $laporan, string $hurufTerakhir, string $judul): void
    {
        $lingkup = array_filter([
            $laporan['filter']['department'] ? 'Departemen '.$laporan['filter']['department'] : null,
            $laporan['filter']['employee'] ? 'Karyawan '.$laporan['filter']['employee'] : null,
            ! empty($laporan['filter']['sumber']) ? 'Sumber: '.(\App\Services\Erp\LaporanKehadiranService::SUMBER[$laporan['filter']['sumber']] ?? $laporan['filter']['sumber']) : null,
        ]);

        $lembar->setCellValue('A1', $judul.' — '.$laporan['periode']);
        $lembar->setCellValue('A2', implode(' · ', array_merge(
            [$laporan['rekap']['karyawan'].' karyawan'],
            $lingkup,
            ['Sumber: ERP HPY, disusun '.$laporan['dibuat']],
        )));

        $lembar->mergeCells("A1:{$hurufTerakhir}1");
        $lembar->mergeCells("A2:{$hurufTerakhir}2");
        $lembar->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $lembar->getStyle('A2')->getFont()->setSize(9)->getColor()->setRGB('5F6368');
    }

    protected function gayaKepala(Worksheet $lembar, string $rentang): void
    {
        $lembar->getStyle($rentang)->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '3C4043']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F3F4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => self::TEPI],
        ]);
    }

    protected function warnaiSel(Worksheet $lembar, string $alamat, ?string $status): void
    {
        [$isi, $teks] = self::WARNA[$status] ?? ['FFFFFF', '3C4043'];

        $lembar->getStyle($alamat)->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $isi]],
            'font' => ['color' => ['rgb' => $teks]],
        ]);
    }

    protected function aturCetak(Worksheet $lembar, string $hurufTerakhir): void
    {
        $lembar->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $lembar->getPageSetup()->setPrintArea("A1:{$hurufTerakhir}".$lembar->getHighestRow());
        $lembar->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 5);
        $lembar->getHeaderFooter()->setOddFooter('&L'.config('app.name').'&RHalaman &P dari &N');
    }
}
