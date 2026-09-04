<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Peta hari libur per Holiday List ERP HPY.
 *
 * Setiap karyawan bisa memiliki Holiday List sendiri (mis. libur bergilir
 * "FRID OFFDAY"), sehingga hari libur harus ditentukan per karyawan:
 *   1. Holiday List pada dokumen Employee,
 *   2. bila kosong, Holiday List bawaan perusahaan,
 *   3. bila keduanya tidak ada, akhir pekan dari config laporan_kehadiran.akhir_pekan.
 */
class PetaLiburService
{
    public function __construct(protected ErpAuthService $auth) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /**
     * Seluruh Holiday List yang menyentuh tahun tersebut.
     *
     * @return array{daftar: array<string, array<string, array{keterangan: string, mingguan: bool}>>, bawaan: array<string, string>}
     *   daftar: nama list => (tanggal => info); bawaan: nama perusahaan => nama list bawaan
     */
    public function tahun(int $tahun): array
    {
        return Cache::remember("peta-libur:v1:{$tahun}", now()->addHour(), fn () => $this->susun($tahun));
    }

    public function lupakan(int $tahun): void
    {
        Cache::forget("peta-libur:v1:{$tahun}");
    }

    /**
     * Info libur seorang karyawan pada satu tanggal, atau null bila hari kerja.
     *
     * @return array{jenis: 'libur'|'akhir_pekan', keterangan: string}|null
     */
    public function libur(array $peta, ?string $namaDaftar, ?string $perusahaan, string $tanggal): ?array
    {
        $namaDaftar = $namaDaftar ?: ($peta['bawaan'][$perusahaan ?? ''] ?? null);

        if ($namaDaftar && isset($peta['daftar'][$namaDaftar])) {
            $info = $peta['daftar'][$namaDaftar][$tanggal] ?? null;

            return $info ? ['jenis' => $info['mingguan'] ? 'akhir_pekan' : 'libur', 'keterangan' => $info['keterangan']] : null;
        }

        // Tidak ada Holiday List sama sekali: pakai akhir pekan dari konfigurasi.
        $t = Carbon::parse($tanggal);
        $akhirPekan = array_map('intval', (array) config('laporan_kehadiran.akhir_pekan', [0, 6]));

        return in_array((int) $t->dayOfWeek, $akhirPekan, true)
            ? ['jenis' => 'akhir_pekan', 'keterangan' => $t->translatedFormat('l')]
            : null;
    }

    /** Karyawan (atau perusahaan) ini memiliki Holiday List yang dikenal. */
    public function punyaDaftar(array $peta, ?string $namaDaftar, ?string $perusahaan): bool
    {
        $namaDaftar = $namaDaftar ?: ($peta['bawaan'][$perusahaan ?? ''] ?? null);

        return $namaDaftar !== null && isset($peta['daftar'][$namaDaftar]);
    }

    /** Hari libur (non-mingguan) pada Holiday List bawaan perusahaan, untuk kepala tabel. */
    public function liburUmum(array $peta, ?string $perusahaan = null): array
    {
        $nama = $perusahaan ? ($peta['bawaan'][$perusahaan] ?? null) : (array_values($peta['bawaan'])[0] ?? null);

        if (! $nama || ! isset($peta['daftar'][$nama])) {
            return [];
        }

        return array_map(
            fn ($i) => $i['keterangan'],
            array_filter($peta['daftar'][$nama], fn ($i) => ! $i['mingguan']),
        );
    }

    protected function susun(int $tahun): array
    {
        $awal = Carbon::create($tahun, 1, 1)->toDateString();
        $akhir = Carbon::create($tahun, 12, 31)->toDateString();
        $daftar = [];
        $bawaan = [];

        try {
            $lists = $this->erp()->getResource(
                'Holiday List',
                [['from_date', '<=', $akhir], ['to_date', '>=', $awal]],
                ['name', 'from_date', 'to_date', 'weekly_off'],
                500,
            );

            foreach ($lists as $l) {
                $doc = $this->erp()->getDocument('Holiday List', $l['name']);
                $peta = [];

                foreach ($doc['holidays'] ?? [] as $h) {
                    if (empty($h['holiday_date'])) {
                        continue;
                    }

                    $peta[$h['holiday_date']] = [
                        'keterangan' => $h['description'] ?: ($l['name'] ?? 'Libur'),
                        'mingguan' => ! empty($h['weekly_off']),
                    ];
                }

                $daftar[$l['name']] = $peta;
            }

            foreach ($this->erp()->getResource('Company', [], ['name', 'default_holiday_list'], 50) as $c) {
                if (! empty($c['default_holiday_list'])) {
                    $bawaan[$c['name']] = $c['default_holiday_list'];
                }
            }
        } catch (ErpException) {
            // Tanpa peta libur, laporan tetap berjalan dengan akhir pekan dari konfigurasi.
        }

        return ['daftar' => $daftar, 'bawaan' => $bawaan];
    }
}
