<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;
use Illuminate\Support\Carbon;

/**
 * Hari libur perusahaan pada ERP HPY.
 *
 * Server dapat menyimpan hari libur dalam dua bentuk: satu daftar berisi
 * banyak tanggal, atau satu catatan untuk setiap tanggal libur. Keduanya
 * disatukan menjadi bentuk yang sama untuk ditampilkan.
 */
class HolidayService
{
    public function __construct(protected ErpAuthService $auth) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /**
     * Seluruh hari libur pada satu tahun.
     *
     * @return array<int, array{tanggal: string, keterangan: string, sumber: string}>
     */
    public function tahunan(int $tahun): array
    {
        $awal = Carbon::create($tahun, 1, 1)->toDateString();
        $akhir = Carbon::create($tahun, 12, 31)->toDateString();

        $daftar = $this->erp()->getResource(
            'Holiday List',
            [['from_date', 'between', [$awal, $akhir]]],
            ['name', 'holiday_list_name', 'from_date', 'to_date', 'total_holidays'],
            200,
            0,
            'from_date asc',
        );

        $hasil = [];

        foreach ($daftar as $item) {
            $rincian = $this->rincianDaftar($item['name']);

            if ($rincian) {
                foreach ($rincian as $libur) {
                    $hasil[] = [
                        'tanggal' => $libur['holiday_date'] ?? $item['from_date'],
                        'keterangan' => $libur['description'] ?? ($item['holiday_list_name'] ?? $item['name']),
                        'sumber' => $item['name'],
                    ];
                }

                continue;
            }

            // Tidak ada rincian: catatan itu sendiri mewakili satu masa libur.
            $mulai = Carbon::parse($item['from_date']);
            $selesai = Carbon::parse($item['to_date'] ?? $item['from_date']);

            for ($t = $mulai->copy(); $t->lte($selesai); $t->addDay()) {
                $hasil[] = [
                    'tanggal' => $t->toDateString(),
                    'keterangan' => $item['holiday_list_name'] ?? $item['name'],
                    'sumber' => $item['name'],
                ];
            }
        }

        return collect($hasil)->sortBy('tanggal')->values()->all();
    }

    /** Hari libur pada satu bulan, dipetakan berdasarkan tanggal. */
    public function petaBulanan(int $tahun, int $bulan): array
    {
        $awal = Carbon::create($tahun, $bulan, 1)->toDateString();
        $akhir = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();

        return collect($this->tahunan($tahun))
            ->filter(fn ($h) => $h['tanggal'] >= $awal && $h['tanggal'] <= $akhir)
            ->keyBy('tanggal')
            ->all();
    }

    /** Peta hari libur (dikunci tanggal) pada rentang tanggal, boleh melintasi tahun. */
    public function petaRentang(Carbon $dari, Carbon $sampai): array
    {
        $awal = $dari->toDateString();
        $akhir = $sampai->toDateString();

        return collect(range((int) $dari->year, (int) $sampai->year))
            ->flatMap(fn ($tahun) => $this->tahunan($tahun))
            ->filter(fn ($h) => $h['tanggal'] >= $awal && $h['tanggal'] <= $akhir)
            ->keyBy('tanggal')
            ->all();
    }

    /** Hari libur berikutnya dari hari ini. */
    public function berikutnya(): ?array
    {
        $hariIni = now()->toDateString();

        $tahunIni = collect($this->tahunan((int) now()->year))->firstWhere('tanggal', '>=', $hariIni);

        if ($tahunIni) {
            return $tahunIni;
        }

        return collect($this->tahunan((int) now()->year + 1))->first();
    }

    protected function rincianDaftar(string $nama): array
    {
        try {
            $doc = $this->erp()->getDocument('Holiday List', $nama);

            return $doc['holidays'] ?? [];
        } catch (ErpException $e) {
            return [];
        }
    }
}
