<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\FingerprintEmployee;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Import data mesin absensi ZKTeco.
 *
 * File karyawan (Excel):
 * - export tabel USERINFO   : USERID, Badgenumber, Name, privilege
 * - daftar manual HR        : KODE, NAMA, KETERANGAN ("out" = sudah keluar)
 *
 * File log tap:
 * - export tabel CHECKINOUT (Excel): USERID, CHECKTIME, CHECKTYPE, SENSORID, sn
 * - attlog.dat dari USB mesin (tab): PIN, waktu, status, verify, workcode, reserved
 *
 * Rekap harian: tap pertama = check_in, tap terakhir = check_out.
 * CHECKTYPE dari mesin diabaikan karena umumnya tidak akurat.
 */
class AbsensiImportService
{
    /** Nama kolom alternatif → nama kolom baku. */
    private const ALIAS_KOLOM = [
        'KODE' => 'USERID', 'PIN' => 'USERID', 'ID' => 'USERID', 'NO' => 'USERID',
        'NAMA' => 'NAME', 'NAMA KARYAWAN' => 'NAME',
        'KETERANGAN' => 'REMARK', 'CATATAN' => 'REMARK',
        'WAKTU' => 'CHECKTIME', 'TIME' => 'CHECKTIME',
    ];

    /** @return array{imported: int} */
    public function importUsers(string $path): array
    {
        $jumlah = 0;

        foreach ($this->bacaExcel($path) as $row) {
            if (! isset($row['USERID'], $row['NAME']) || ! is_numeric($row['USERID']) || trim((string) $row['NAME']) === '') {
                continue;
            }

            $keterangan = trim((string) ($row['REMARK'] ?? '')) ?: null;
            $badge = trim((string) ($row['BADGENUMBER'] ?? '')) ?: (string) (int) $row['USERID'];

            $data = [
                'badge_number' => $badge,
                'name' => trim((string) $row['NAME']),
                'privilege' => (int) ($row['PRIVILEGE'] ?? 0),
                'keterangan' => $keterangan,
                'aktif' => ! preg_match('/\b(out|keluar|resign)\b/i', (string) $keterangan),
            ];

            FingerprintEmployee::updateOrCreate(['machine_userid' => (int) $row['USERID']], $data);
            $jumlah++;
        }

        return ['imported' => $jumlah];
    }

    /**
     * @param  string|null  $namaAsli  Nama file asli (untuk deteksi jenis dan nomor seri mesin dari "SN_attlog.dat")
     * @return array{new: int, duplicate: int, skipped: int, machine_sn: ?string}
     */
    public function importLogs(string $path, ?string $namaAsli = null): array
    {
        $baru = 0;
        $duplikat = 0;
        $dilewati = 0;
        $sn = $this->nomorSeriDariNama($namaAsli ?: $path);
        $pinTerlihat = [];

        foreach ($this->bacaBaris($path, $namaAsli) as $row) {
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
                    'machine_sn' => isset($row['SN']) && $row['SN'] !== null ? (string) $row['SN'] : $sn,
                ],
            );

            $log->wasRecentlyCreated ? $baru++ : $duplikat++;
            $pinTerlihat[(int) $row['USERID']] = true;
        }

        // Catat nomor seri mesin pada karyawan yang tap di mesin ini.
        if ($sn && $pinTerlihat) {
            FingerprintEmployee::whereIn('machine_userid', array_keys($pinTerlihat))
                ->whereNull('machine_sn')
                ->update(['machine_sn' => $sn]);
        }

        return ['new' => $baru, 'duplicate' => $duplikat, 'skipped' => $dilewati, 'machine_sn' => $sn];
    }

    /**
     * Nomor seri / nomor mesin dari nama file ekspor USB ZKTeco, mis.
     * "CPAK233660226_attlog.dat" atau "173_attlog.dat" (nomor mesin soilens).
     */
    public function nomorSeriDariNama(string $nama): ?string
    {
        return preg_match('/^([A-Za-z0-9]{3,})_attlog/i', basename($nama), $m) ? strtoupper($m[1]) : null;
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
        $batas = config('erp.batas_lintas_hari');

        AttendanceLog::orderBy('machine_userid')->orderBy('check_time')
            ->get()
            ->groupBy('machine_userid')
            ->flatMap(fn ($logs) => $this->kelompokkanPerHari($logs, $dedupDetik, $batas))
            ->each(function (array $hari) use (&$jumlah) {
                [$tanggal, $bersih] = $hari;
                $pertama = $bersih[0];
                $terakhir = end($bersih);

                Attendance::updateOrCreate(
                    [
                        'machine_userid' => $pertama->machine_userid,
                        'work_date' => $tanggal,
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
     * Kelompokkan tap satu karyawan per hari kerja, buang tap ganda (<= $dedupDetik).
     * Tap sebelum jam $batas (mis. "05:00") ikut hari sebelumnya bila hari itu
     * baru punya satu tap: itu jam pulang lembur lewat tengah malam. Bila hari
     * sebelumnya sudah punya jam pulang, tap dini hari dianggap jam masuk hari itu.
     *
     * @return array<int, array{0: string, 1: array<int, AttendanceLog>}>
     */
    protected function kelompokkanPerHari($logs, int $dedupDetik, ?string $batas): array
    {
        $hari = [];

        foreach ($logs->groupBy(fn ($log) => $log->check_time->toDateString()) as $tanggal => $isi) {
            $bersih = [];
            foreach ($isi as $log) {
                $terakhir = end($bersih);
                if (! $terakhir || abs($log->check_time->diffInSeconds($terakhir->check_time)) > $dedupDetik) {
                    $bersih[] = $log;
                }
            }
            $hari[$tanggal] = $bersih;
        }

        if ($batas) {
            foreach (array_keys($hari) as $tanggal) {
                $kemarin = Carbon::parse($tanggal)->subDay()->toDateString();

                if (! isset($hari[$kemarin], $hari[$tanggal]) || count($hari[$kemarin]) !== 1) {
                    continue;
                }

                $dini = array_values(array_filter($hari[$tanggal], fn ($l) => $l->check_time->format('H:i') < $batas));

                if (! $dini) {
                    continue;
                }

                $hari[$kemarin] = array_merge($hari[$kemarin], $dini);
                $hari[$tanggal] = array_values(array_filter($hari[$tanggal], fn ($l) => $l->check_time->format('H:i') >= $batas));

                if (! $hari[$tanggal]) {
                    unset($hari[$tanggal]);
                }
            }
        }

        $hasil = [];
        foreach ($hari as $tanggal => $bersih) {
            $hasil[] = [(string) $tanggal, $bersih];
        }

        return $hasil;
    }

    /**
     * Preview isi file untuk ditampilkan sebelum import.
     *
     * @return array{total: int, rows: array<int, array<string, mixed>>}
     */
    public function preview(string $path, int $maksBaris = 10): array
    {
        $baris = $this->bacaBaris($path);

        $rows = array_map(function (array $row) {
            if (array_key_exists('CHECKTIME', $row)) {
                $waktu = $this->parseWaktu($row['CHECKTIME']);
                $row['CHECKTIME'] = $waktu ? $waktu->format('Y-m-d H:i:s') : $row['CHECKTIME'];
            }

            return $row;
        }, array_slice($baris, 0, $maksBaris));

        return ['total' => count($baris), 'rows' => $rows];
    }

    /** Pilih pembaca sesuai jenis file: Excel atau attlog.dat mesin. */
    private function bacaBaris(string $path, ?string $namaAsli = null): array
    {
        return $this->adalahAttlog($path, $namaAsli) ? $this->bacaAttlog($path) : $this->bacaExcel($path);
    }

    /** attlog.dat = teks tab-separated tanpa header; Excel = berkas zip/biner. */
    public function adalahAttlog(string $path, ?string $namaAsli = null): bool
    {
        $ekstensi = strtolower(pathinfo($namaAsli ?: $path, PATHINFO_EXTENSION));

        if (in_array($ekstensi, ['dat', 'txt', 'csv'], true)) {
            return true;
        }

        if (in_array($ekstensi, ['xlsx', 'xls'], true) || ! is_file($path)) {
            return false;
        }

        $awal = (string) file_get_contents($path, false, null, 0, 64);

        return $awal !== '' && ! str_starts_with($awal, 'PK') && ! str_starts_with($awal, "\xD0\xCF");
    }

    /**
     * Baca attlog.dat: "PIN<TAB>YYYY-mm-dd HH:ii:ss<TAB>status<TAB>verify<TAB>workcode<TAB>reserved".
     * Dikembalikan dengan nama kolom yang sama seperti export CHECKINOUT.
     */
    private function bacaAttlog(string $path): array
    {
        if (! is_file($path)) {
            throw new \RuntimeException("File tidak ditemukan: {$path}");
        }

        $hasil = [];

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
            $kolom = preg_split('/\t+|\s{2,}/', trim($baris));

            if (count($kolom) < 2 || ! is_numeric($kolom[0])) {
                continue;
            }

            $hasil[] = [
                'USERID' => (int) $kolom[0],
                'CHECKTIME' => trim($kolom[1]),
                'CHECKTYPE' => isset($kolom[2]) ? (string) $kolom[2] : null,
                'SENSORID' => isset($kolom[3]) ? (string) $kolom[3] : null,
                'SN' => null,
            ];
        }

        return $hasil;
    }

    /** Baca sheet pertama sebagai array asosiatif berdasarkan baris header. */
    private function bacaExcel(string $path): array
    {
        if (! is_file($path)) {
            throw new \RuntimeException("File tidak ditemukan: {$path}");
        }

        $sheet = IOFactory::load($path)->getActiveSheet();
        $rows = $sheet->toArray(null, false, false, false);
        $header = array_map(function ($h) {
            $h = strtoupper(trim((string) $h));

            return self::ALIAS_KOLOM[$h] ?? $h;
        }, array_shift($rows));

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
