<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\FingerprintEmployee;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Import data mesin absensi ZKTeco dari file Excel:
 * - file users     : export tabel USERINFO   (USERID, Badgenumber, Name, privilege)
 * - file checkinout: export tabel CHECKINOUT (USERID, CHECKTIME, CHECKTYPE, SENSORID, sn)
 *
 * Rekap harian: tap pertama = check_in, tap terakhir = check_out.
 * CHECKTYPE dari mesin diabaikan karena umumnya tidak akurat.
 */
class AbsensiImportService
{
    /** @return array{imported: int} */
    public function importUsers(string $path): array
    {
        $jumlah = 0;

        foreach ($this->bacaExcel($path) as $row) {
            if (! isset($row['USERID'], $row['NAME'])) {
                continue;
            }

            FingerprintEmployee::updateOrCreate(
                ['machine_userid' => (int) $row['USERID']],
                [
                    'badge_number' => trim((string) ($row['BADGENUMBER'] ?? '')),
                    'name' => trim((string) $row['NAME']),
                    'privilege' => (int) ($row['PRIVILEGE'] ?? 0),
                ],
            );
            $jumlah++;
        }

        return ['imported' => $jumlah];
    }

    /** @return array{new: int, duplicate: int, skipped: int} */
    public function importLogs(string $path): array
    {
        $baru = 0;
        $duplikat = 0;
        $dilewati = 0;

        foreach ($this->bacaExcel($path) as $row) {
            if (! isset($row['USERID'], $row['CHECKTIME'])) {
                continue;
            }

            $waktu = $this->parseWaktu($row['CHECKTIME']);
            if (! $waktu) {
                $dilewati++;

                continue;
            }

            $log = AttendanceLog::firstOrCreate(
                ['machine_userid' => (int) $row['USERID'], 'check_time' => $waktu],
                [
                    'check_type' => $row['CHECKTYPE'] ?? null,
                    'sensor_id' => isset($row['SENSORID']) ? (string) $row['SENSORID'] : null,
                    'machine_sn' => isset($row['SN']) ? (string) $row['SN'] : null,
                ],
            );

            $log->wasRecentlyCreated ? $baru++ : $duplikat++;
        }

        return ['new' => $baru, 'duplicate' => $duplikat, 'skipped' => $dilewati];
    }

    /**
     * Hitung ulang rekap harian dari seluruh log.
     * Tap ganda berjarak <= $dedupDetik dari tap yang dipakai sebelumnya dibuang.
     *
     * @return array{days: int}
     */
    public function rekapHarian(int $dedupDetik = 120): array
    {
        $jumlah = 0;

        AttendanceLog::orderBy('machine_userid')->orderBy('check_time')
            ->get()
            ->groupBy(fn ($log) => $log->machine_userid.'|'.$log->check_time->toDateString())
            ->each(function ($logs) use ($dedupDetik, &$jumlah) {
                $bersih = [];
                foreach ($logs as $log) {
                    $terakhir = end($bersih);
                    if (! $terakhir || $log->check_time->diffInSeconds($terakhir->check_time) > $dedupDetik) {
                        $bersih[] = $log;
                    }
                }

                $pertama = $bersih[0];
                $terakhir = end($bersih);

                Attendance::updateOrCreate(
                    [
                        'machine_userid' => $pertama->machine_userid,
                        'work_date' => $pertama->check_time->toDateString(),
                    ],
                    [
                        'check_in' => $pertama->check_time,
                        'check_out' => count($bersih) > 1 ? $terakhir->check_time : null,
                        'tap_count' => count($bersih),
                    ],
                );
                $jumlah++;
            });

        return ['days' => $jumlah];
    }

    /**
     * Preview isi file untuk ditampilkan sebelum import.
     *
     * @return array{total: int, rows: array<int, array<string, mixed>>}
     */
    public function preview(string $path, int $maksBaris = 10): array
    {
        $baris = $this->bacaExcel($path);

        $rows = array_map(function (array $row) {
            if (array_key_exists('CHECKTIME', $row)) {
                $waktu = $this->parseWaktu($row['CHECKTIME']);
                $row['CHECKTIME'] = $waktu ? $waktu->format('Y-m-d H:i:s') : $row['CHECKTIME'];
            }

            return $row;
        }, array_slice($baris, 0, $maksBaris));

        return ['total' => count($baris), 'rows' => $rows];
    }

    /** Baca sheet pertama sebagai array asosiatif berdasarkan baris header. */
    private function bacaExcel(string $path): array
    {
        if (! is_file($path)) {
            throw new \RuntimeException("File tidak ditemukan: {$path}");
        }

        $sheet = IOFactory::load($path)->getActiveSheet();
        $rows = $sheet->toArray(null, false, false, false);
        $header = array_map(fn ($h) => strtoupper(trim((string) $h)), array_shift($rows));

        $hasil = [];
        foreach ($rows as $row) {
            if (! array_filter($row, fn ($v) => $v !== null && $v !== '')) {
                continue; // baris kosong
            }
            $hasil[] = array_combine($header, array_pad($row, count($header), null));
        }

        return $hasil;
    }

    /** CHECKTIME bisa berupa serial number Excel atau string tanggal. */
    private function parseWaktu(mixed $nilai): ?Carbon
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        if (is_numeric($nilai)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $nilai));
        }

        try {
            return Carbon::parse((string) $nilai);
        } catch (\Throwable) {
            return null;
        }
    }
}
