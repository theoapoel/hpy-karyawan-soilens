<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Berkas Excel kerja di hari libur: lembar Rincian dan Per Karyawan. */
class LaporanKerjaLiburExcel
{
    protected const TEPI = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DADCE0']];

    public function buat(array $laporan): Xlsx
    {
        $buku = new Spreadsheet();
        $buku->getProperties()->setCreator(config('app.name'))->setTitle('Kerja di Hari Libur '.$laporan['periode']);

        $rincian = $buku->getActiveSheet();
        $rincian->setTitle('Rincian');
        $this->judul($rincian, $laporan, 'I', 'Kerja di Hari Libur');
        $rincian->fromArray(['Tanggal', 'Hari', 'Jenis Libur', 'ID', 'Nama Karyawan', 'Departemen', 'Status', 'Masuk', 'Pulang', 'Jam Kerja', 'No. Dokumen'], null, 'A4');
        $this->gayaKepala($rincian, 'A4:K4');
        $r = 5;

        foreach ($laporan['baris'] as $b) {
            $rincian->fromArray([
                Carbon::parse($b['tanggal'])->format('d/m/Y'), $b['nama_hari'], $b['jenis'] === 'libur' ? $b['keterangan'] : 'Akhir pekan',
                $b['id'], $b['nama'], $b['departemen'] ?? '', $b['label_status'], $b['masuk'] ?? '', $b['pulang'] ?? '',
                $b['jam'] > 0 ? $b['jam'] : null, $b['nomor'],
            ], null, "A{$r}");
            $rincian->setCellValueExplicit("D{$r}", $b['id'], DataType::TYPE_STRING);

            if ($b['jenis'] === 'libur') {
                $rincian->getStyle("C{$r}")->getFont()->getColor()->setRGB('D93025');
            }

            $r++;
        }

        $this->selesai($rincian, 'K', $r, ['A' => 12, 'B' => 10, 'C' => 22, 'D' => 14, 'E' => 28, 'F' => 18, 'G' => 16, 'H' => 8, 'I' => 8, 'J' => 10, 'K' => 20], 'J');

        $per = $buku->createSheet();
        $per->setTitle('Per Karyawan');
        $this->judul($per, $laporan, 'G', 'Rekap Kerja di Hari Libur per Karyawan');
        $per->fromArray(['No', 'ID', 'Nama Karyawan', 'Departemen', 'Hari', 'Akhir Pekan', 'Libur Nasional', 'Jam Kerja', 'Tanggal'], null, 'A4');
        $this->gayaKepala($per, 'A4:I4');
        $r = 5;

        foreach ($laporan['per_karyawan'] as $i => $k) {
            $per->fromArray([
                $i + 1, $k['id'], $k['nama'], $k['departemen'] ?? '', $k['hari'], $k['akhir_pekan'], $k['libur'],
                $k['jam'] > 0 ? $k['jam'] : null, implode(', ', array_map(fn ($t) => Carbon::parse($t)->format('d/m'), $k['tanggal'])),
            ], null, "A{$r}");
            $per->setCellValueExplicit("B{$r}", $k['id'], DataType::TYPE_STRING);
            $r++;
        }

        $this->selesai($per, 'I', $r, ['A' => 5, 'B' => 14, 'C' => 28, 'D' => 18, 'E' => 8, 'F' => 12, 'G' => 14, 'H' => 10, 'I' => 40], 'H');

        $buku->setActiveSheetIndex(0);

        return new Xlsx($buku);
    }

    public function namaBerkas(array $laporan): string
    {
        return sprintf('Kerja-Hari-Libur-%s-sd-%s.xlsx', $laporan['dari'], $laporan['sampai']);
    }

    protected function judul(Worksheet $lembar, array $laporan, string $akhir, string $judul): void
    {
        $lembar->setCellValue('A1', $judul.' — '.$laporan['periode']);
        $lembar->setCellValue('A2', implode(' · ', array_filter([
            $laporan['rekap']['catatan'].' catatan, '.$laporan['rekap']['karyawan'].' karyawan',
            $laporan['filter']['department'] ? 'Departemen '.$laporan['filter']['department'] : null,
            $laporan['filter']['employee'] ? 'Karyawan '.$laporan['filter']['employee'] : null,
            'Sumber: ERP HPY, disusun '.$laporan['dibuat'],
        ])));
        $lembar->mergeCells("A1:{$akhir}1");
        $lembar->mergeCells("A2:{$akhir}2");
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

    protected function selesai(Worksheet $lembar, string $akhir, int $barisBerikut, array $lebar, string $kolomJam): void
    {
        if ($barisBerikut > 5) {
            $lembar->getStyle("A5:{$akhir}".($barisBerikut - 1))->getBorders()->getAllBorders()->applyFromArray(self::TEPI);
            $lembar->getStyle("{$kolomJam}5:{$kolomJam}".($barisBerikut - 1))->getNumberFormat()->setFormatCode('#,##0.0');
            $lembar->setAutoFilter("A4:{$akhir}".($barisBerikut - 1));
        } else {
            $lembar->setCellValue('A5', 'Tidak ada karyawan yang bekerja pada hari libur di rentang ini.');
        }

        foreach ($lebar as $huruf => $l) {
            $lembar->getColumnDimension($huruf)->setWidth($l);
        }

        $lembar->freezePane('A5');
        $lembar->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
        $lembar->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 4);
        $lembar->getHeaderFooter()->setOddFooter('&L'.config('app.name').'&RHalaman &P dari &N');
    }
}
