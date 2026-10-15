<?php

namespace App\Console\Commands;

use App\Models\FingerprintEmployee;
use App\Services\PemetaanAbsensiService;
use Illuminate\Console\Command;

/**
 * Petakan PIN mesin absensi ke Employee ERP HPY dari terminal.
 * Masuk ke ERP memakai ERP_USER/ERP_PASSWORD (atau kunci API) di .env.
 */
class AbsensiPetakanCommand extends Command
{
    protected $signature = 'absensi:petakan
        {--pin= : Petakan satu PIN secara manual (gabungkan dengan --employee)}
        {--employee= : ID Employee ERP tujuan, kosongkan untuk melepas pemetaan}
        {--daftar : Hanya tampilkan tabel pemetaan saat ini}';

    protected $description = 'Petakan karyawan mesin absensi (PIN) ke Employee ERP HPY';

    public function handle(PemetaanAbsensiService $pemetaan): int
    {
        try {
            if ($pemetaan->pastikanCustomField()) {
                $this->info('Custom field "ID Mesin Absensi" dibuat di Employee ERP.');
            }

            if ($pin = $this->option('pin')) {
                $fp = FingerprintEmployee::where('machine_userid', (int) $pin)->first();

                if (! $fp) {
                    $this->error("PIN {$pin} tidak ada di tabel karyawan mesin.");

                    return self::FAILURE;
                }

                $pemetaan->simpan($fp, $this->option('employee') ?: null);
                $fp->refresh();
                $this->info($fp->erp_employee
                    ? "PIN {$fp->machine_userid} ({$fp->name}) → {$fp->erp_employee} {$fp->erp_employee_name}"
                    : "Pemetaan PIN {$fp->machine_userid} dilepas.");
            } elseif (! $this->option('daftar')) {
                $hasil = $pemetaan->petakanOtomatis();
                $this->info("{$hasil['dipetakan']} PIN dipetakan otomatis.");

                foreach ($hasil['ragu'] as $r) {
                    $this->warn("  PIN {$r['pin']} {$r['nama']}: lebih dari satu kandidat → ".implode(', ', $r['kandidat']));
                }

                foreach ($hasil['gagal'] as $g) {
                    $this->error("  PIN {$g['pin']} {$g['nama']}: {$g['pesan']}");
                }
            }
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['PIN', 'Nama mesin', 'Ket.', 'Employee ERP', 'Nama ERP'],
            FingerprintEmployee::orderBy('machine_userid')->get()
                ->map(fn ($f) => [$f->machine_userid, $f->name, $f->keterangan ?? '', $f->erp_employee ?? '—', $f->erp_employee_name ?? ''])
                ->all(),
        );

        $this->line('Belum dipetakan: '.FingerprintEmployee::belumDipetakan()->count());

        return self::SUCCESS;
    }
}
