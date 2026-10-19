<?php

namespace App\Services\Erp;

use Illuminate\Support\Carbon;

/**
 * Melengkapi jam masuk/pulang pada catatan Attendance dari Employee Checkin.
 *
 * KHUSUS GACIMA. Aplikasi absen desktop gacima membuat Attendance tanpa
 * mengisi in_time dan out_time. Jam tap yang sebenarnya hanya ada di teks
 * remarks Employee Checkin ("Absen Pulang pukul 2026-10-19 17:08:57."),
 * sedangkan kolom waktunya berisi waktu sinkron ke HPYERP yang bisa tertunda
 * belasan menit atau lebih. Layanan ini hanya aktif bila
 * config('erp.jam_dari_remarks') benar; server lain tidak tersentuh.
 */
class JamAbsensiService
{
    public function __construct(protected ErpAuthService $auth) {}

    public static function aktif(): bool
    {
        return (bool) config('erp.jam_dari_remarks');
    }

    /**
     * Waktu tap sebenarnya dari satu baris Employee Checkin: stempel pada remarks,
     * atau kolom waktu bila remarks tidak berpola.
     */
    public static function waktuTap(array $log): ?string
    {
        if (preg_match('/pukul\s+(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})/u', (string) ($log['remarks'] ?? ''), $m)) {
            return str_replace('T', ' ', $m[1]);
        }

        $waktu = (string) ($log['time'] ?? '');

        return $waktu !== '' ? substr($waktu, 0, 19) : null;
    }

    /**
     * Isi in_time, out_time, working_hours, dan late_entry yang kosong pada catatan Attendance.
     * Nilai yang sudah ada di HPYERP tidak pernah ditimpa.
     *
     * @param  array<int, array>  $catatan  baris Attendance (kunci employee, attendance_date, in_time, out_time, ...)
     */
    public function lengkapi(array $catatan): array
    {
        if (! self::aktif() || ! $catatan) {
            return $catatan;
        }

        $perlu = array_filter($catatan, fn ($c) => empty($c['in_time']) || empty($c['out_time']));

        if (! $perlu) {
            return $catatan;
        }

        $tanggal = array_column($perlu, 'attendance_date');
        $karyawan = array_values(array_unique(array_column($perlu, 'employee')));
        $peta = $this->petaTap(min($tanggal), max($tanggal), count($karyawan) === 1 ? $karyawan[0] : null);
        $batas = (string) config('erp.batas_terlambat', '08:00:00');

        foreach ($catatan as $i => $c) {
            $tap = $peta[$c['employee'] ?? ''][$c['attendance_date'] ?? ''] ?? null;

            if (! $tap) {
                continue;
            }

            if (empty($c['in_time']) && ! empty($tap['masuk'])) {
                $catatan[$i]['in_time'] = $tap['masuk'];
            }

            if (empty($c['out_time']) && ! empty($tap['pulang'])) {
                $catatan[$i]['out_time'] = $tap['pulang'];
            }

            $masuk = $catatan[$i]['in_time'] ?? null;
            $pulang = $catatan[$i]['out_time'] ?? null;

            if ($masuk && $pulang && empty($c['working_hours'])) {
                $selisih = Carbon::parse($pulang)->diffInSeconds(Carbon::parse($masuk), false);
                $catatan[$i]['working_hours'] = $selisih < 0 ? round(-$selisih / 3600, 2) : 0;
            }

            // late_entry hanya dihitung untuk jam masuk yang baru kita isi.
            if (empty($c['in_time']) && ! empty($tap['masuk']) && empty($c['late_entry'])) {
                $catatan[$i]['late_entry'] = Carbon::parse($tap['masuk'])->format('H:i:s') > $batas ? 1 : 0;
            }
        }

        return $catatan;
    }

    /**
     * Tap paling awal (IN) dan paling akhir (OUT) per karyawan per tanggal tap sebenarnya.
     *
     * @return array<string, array<string, array{masuk: ?string, pulang: ?string}>>
     */
    public function petaTap(string $dari, string $sampai, ?string $employeeId = null): array
    {
        // Tap bisa tersinkron sampai beberapa hari kemudian; baca lebih lebar lalu saring menurut stempel remarks.
        $awal = Carbon::parse($dari)->startOfDay()->format('Y-m-d H:i:s');
        $akhir = Carbon::parse($sampai)->addDays(3)->endOfDay()->format('Y-m-d H:i:s');

        $filter = [['time', 'between', [$awal, $akhir]]];

        if ($employeeId) {
            $filter[] = ['employee', '=', $employeeId];
        }

        $hasil = [];
        $mulai = 0;
        $ukuran = 1000;

        do {
            $halaman = $this->auth->klien()->getResource(
                'Employee Checkin',
                $filter,
                ['employee', 'log_type', 'time', 'remarks'],
                $ukuran,
                $mulai,
                'time asc',
            );

            foreach ($halaman as $log) {
                $waktu = self::waktuTap($log);

                if (! $waktu) {
                    continue;
                }

                $tgl = substr($waktu, 0, 10);

                if ($tgl < $dari || $tgl > $sampai) {
                    continue;
                }

                $kunci = strtoupper($log['log_type'] ?? '') === 'OUT' ? 'pulang' : 'masuk';
                $sekarang = $hasil[$log['employee']][$tgl][$kunci] ?? null;

                if ($sekarang === null
                    || ($kunci === 'masuk' && $waktu < $sekarang)
                    || ($kunci === 'pulang' && $waktu > $sekarang)) {
                    $hasil[$log['employee']][$tgl][$kunci] = $waktu;
                }
            }

            $mulai += $ukuran;
        } while (count($halaman) === $ukuran && $mulai < 40000);

        return $hasil;
    }
}
