<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Berkas Excel ulang tahun karyawan: satu lembar per tahun (12 bulan berurutan)
 * dan satu lembar untuk bulan yang dipilih.
 */
class LaporanUlangTahunExcel
{
    protected const TEPI = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DADCE0']];

    /** @param  array  $ikhtisar  hasil UlangTahunService::tahunan() */
    public function buat(array $ikhtisar, int $tahun, int $bulan, ?string $department = null): Xlsx
    {
        $buku = new Spreadsheet();
        $buku->getProperties()->setCreator(config('app.name'))->setTitle('Ulang Tahun Karyawan '.$tahun);

        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('Setahun');
        $this->isi($lembar, $ikhtisar, "Ulang Tahun Karyawan {$tahun}", $department);

        $bulanTerpilih = array_values(array_filter($ikhtisar, fn ($b) => $b['bulan'] === $bulan));
        $lembar2 = $buku->createSheet();
        $lembar2->setTitle(Carbon::create($tahun, $bulan, 1)->translatedFormat('F'));
        $this->isi($lembar2, $bulanTerpilih, 'Ulang Tahun Karyawan '.Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y'), $department);

        $buku->setActiveSheetIndex(0);

        return new Xlsx($buku);
    }

    public function namaBerkas(int $tahun, ?string $department = null): string
    {
        $akhiran = $department ? preg_replace('/[^A-Za-z0-9]+/', '-', $department) : 'Semua';

        return "Ulang-Tahun-Karyawan-{$tahun}-{$akhiran}.xlsx";
    }

    protected function isi($lembar, array $ikhtisar, string $judul, ?string $department): void
    {
        $kepala = ['No', 'Bulan', 'Tanggal', 'Hari', 'ID', 'Nama Karyawan', 'Departemen', 'Jabatan', 'Tanggal Lahir', 'Usia ke-', 'Bergabung'];

        $lembar->setCellValue('A1', $judul);
        $lembar->setCellValue('A2', implode(' · ', array_filter([
            $department ? 'Departemen '.$department : 'Seluruh departemen',
            'Sumber: ERP HPY, disusun '.now()->translatedFormat('d F Y H:i'),
        ])));
        $lembar->mergeCells('A1:K1');
        $lembar->mergeCells('A2:K2');
        $lembar->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $lembar->getStyle('A2')->getFont()->setSize(9)->getColor()->setRGB('5F6368');

        $lembar->fromArray($kepala, null, 'A4');
        $lembar->getStyle('A4:K4')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '3C4043']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F3F4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => self::TEPI],
        ]);

        $baris = 5;
        $no = 1;

        foreach ($ikhtisar as $bl) {
            foreach ($bl['baris'] as $b) {
                $lembar->fromArray([
                    $no++, $bl['nama_bulan'], Carbon::parse($b['tanggal'])->format('d/m/Y'), $b['nama_hari'], $b['id'], $b['nama'],
                    $b['departemen'] ?? '', $b['jabatan'] ?? '', Carbon::parse($b['lahir'])->format('d/m/Y'), $b['usia'],
                    $b['bergabung'] ? Carbon::parse($b['bergabung'])->format('d/m/Y') : '',
                ], null, "A{$baris}");
                $lembar->setCellValueExplicit("E{$baris}", $b['id'], DataType::TYPE_STRING);

                if ($b['hari_ini']) {
                    $lembar->getStyle("A{$baris}:K{$baris}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6F4EA');
                }

                $baris++;
            }
        }

        if ($baris > 5) {
            $lembar->getStyle('A5:K'.($baris - 1))->getBorders()->getAllBorders()->applyFromArray(self::TEPI);
            $lembar->getStyle('J5:J'.($baris - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $lembar->setAutoFilter('A4:K'.($baris - 1));
        } else {
            $lembar->setCellValue('A5', 'Tidak ada karyawan yang berulang tahun.');
        }

        foreach (['A' => 5, 'B' => 12, 'C' => 12, 'D' => 10, 'E' => 14, 'F' => 28, 'G' => 18, 'H' => 18, 'I' => 13, 'J' => 9, 'K' => 12] as $huruf => $lebar) {
            $lembar->getColumnDimension($huruf)->setWidth($lebar);
        }

        $lembar->freezePane('A5');
        $lembar->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
        $lembar->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 4);
        $lembar->getHeaderFooter()->setOddFooter('&L'.config('app.name').'&RHalaman &P dari &N');
    }
}
