<?php

namespace App\Services;

use App\Models\FingerprintEmployee;
use App\Services\Erp\ErpAuthService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Pemetaan karyawan mesin absensi (PIN) ke Employee ERP HPY.
 *
 * Daftar dari mesin hanya memuat karyawan yang memakai finger dan namanya
 * berupa nama panggilan, jadi pencocokan otomatis hanya dipakai bila hasilnya
 * tunggal; sisanya dipetakan HR secara manual. Pemetaan juga ditulis ke kolom
 * `attendance_device_id` pada Employee ERP (ada di ERPNext 13 maupun 15) agar
 * bisa dipakai integrasi biometrik ERP sendiri, serta ke custom field
 * `id_mesin_absensi` (Custom Field "Employee-id_mesin_absensi").
 */
class PemetaanAbsensiService
{
    public const FIELD = ['name', 'employee_name', 'status', 'department', 'attendance_device_id', 'id_mesin_absensi'];

    /** Custom field Employee ERP yang menyimpan PIN mesin; ditulis bersama attendance_device_id. */
    public const FIELD_PIN = 'id_mesin_absensi';

    public function __construct(protected ErpAuthService $auth) {}

    /**
     * Semua Employee ERP (aktif dan tidak) untuk pilihan pemetaan.
     *
     * @return array<int, array{name: string, employee_name: string, status: string, department: ?string, attendance_device_id: ?string}>
     */
    public function daftarEmployeeErp(bool $segar = false): array
    {
        $kunci = 'pemetaan-absensi:v1:employee';

        if ($segar) {
            Cache::forget($kunci);
        }

        return Cache::remember($kunci, now()->addMinutes(10), function () {
            $data = $this->auth->klien()->getResource('Employee', [], self::FIELD, 1000, 0, 'employee_name asc');

            usort($data, fn ($a, $b) => [$a['status'] !== 'Active', $a['employee_name']] <=> [$b['status'] !== 'Active', $b['employee_name']]);

            return $data;
        });
    }

    /**
     * Petakan otomatis semua PIN yang belum dipetakan.
     *
     * Urutan: (1) Employee ERP yang attendance_device_id-nya = PIN,
     * (2) nama panggilan cocok persis dengan nama lengkap,
     * (3) nama panggilan cocok dengan salah satu kata nama lengkap dan
     *     hanya satu Employee yang cocok.
     *
     * Karyawan mesin yang sudah nonaktif ("out") dilewati.
     *
     * @return array{dipetakan: int, ragu: array<int, array{pin: int, nama: string, kandidat: array<int, string>}>, gagal: array<int, array{pin: int, nama: string, pesan: string}>}
     */
    public function petakanOtomatis(): array
    {
        $erp = $this->daftarEmployeeErp(true);
        $terpakai = FingerprintEmployee::whereNotNull('erp_employee')->pluck('erp_employee')->all();
        $tersedia = array_values(array_filter($erp, fn ($e) => ! in_array($e['name'], $terpakai, true)));

        $dipetakan = 0;
        $ragu = [];
        $gagal = [];

        foreach (FingerprintEmployee::belumDipetakan()->where('aktif', true)->orderBy('machine_userid')->get() as $fp) {
            $kandidat = $this->kandidat($fp, $tersedia);

            if (count($kandidat) === 1) {
                try {
                    $this->simpan($fp, $kandidat[0]['name'], $kandidat[0]['employee_name']);
                } catch (\Throwable $e) {
                    $gagal[] = ['pin' => $fp->machine_userid, 'nama' => $fp->name, 'pesan' => $e->getMessage()];

                    continue;
                }

                $tersedia = array_values(array_filter($tersedia, fn ($e) => $e['name'] !== $kandidat[0]['name']));
                $dipetakan++;
            } elseif (count($kandidat) > 1) {
                $ragu[] = [
                    'pin' => $fp->machine_userid,
                    'nama' => $fp->name,
                    'kandidat' => array_column($kandidat, 'employee_name'),
                ];
            }
        }

        return ['dipetakan' => $dipetakan, 'ragu' => $ragu, 'gagal' => $gagal];
    }

    /** Kandidat Employee ERP untuk satu karyawan mesin. */
    protected function kandidat(FingerprintEmployee $fp, array $tersedia): array
    {
        $pin = (string) $fp->machine_userid;

        $viaDevice = array_values(array_filter($tersedia, fn ($e) => trim((string) ($e[self::FIELD_PIN] ?? '')) === $pin
            || trim((string) ($e['attendance_device_id'] ?? '')) === $pin));
        if ($viaDevice) {
            return $viaDevice;
        }

        $nama = $this->normalkan($fp->name);
        if ($nama === '') {
            return [];
        }

        $persis = array_values(array_filter($tersedia, fn ($e) => $this->normalkan($e['employee_name']) === $nama));
        if ($persis) {
            return $persis;
        }

        $kataNama = explode(' ', $nama);

        return array_values(array_filter($tersedia, function ($e) use ($nama, $kataNama) {
            $kata = explode(' ', $this->normalkan($e['employee_name']));

            // seluruh nama panggilan muncul berurutan, atau kata pertamanya adalah salah satu kata nama lengkap
            return str_contains(' '.implode(' ', $kata).' ', ' '.$nama.' ')
                || (count($kataNama) === 1 && in_array($kataNama[0], $kata, true));
        }));
    }

    /** Simpan pemetaan satu PIN dan tulis ke ERP; $erpEmployee null = lepas pemetaan. */
    public function simpan(FingerprintEmployee $fp, ?string $erpEmployee, ?string $erpEmployeeName = null): void
    {
        $erpEmployee = $erpEmployee ?: null;

        if ($erpEmployee && $erpEmployeeName === null) {
            $erpEmployeeName = collect($this->daftarEmployeeErp())->firstWhere('name', $erpEmployee)['employee_name'] ?? null;
        }

        if ($erpEmployee) {
            $bentrok = FingerprintEmployee::where('erp_employee', $erpEmployee)
                ->where('id', '!=', $fp->id)
                ->first();

            if ($bentrok) {
                throw new \RuntimeException("Employee {$erpEmployeeName} sudah dipetakan ke PIN {$bentrok->machine_userid} ({$bentrok->name}).");
            }
        }

        $sebelumnya = $fp->erp_employee;

        $fp->fill([
            'erp_employee' => $erpEmployee,
            'erp_employee_name' => $erpEmployee ? $erpEmployeeName : null,
        ])->save();

        $klien = $this->auth->klien();

        if ($sebelumnya && $sebelumnya !== $erpEmployee) {
            $klien->updateDocument('Employee', $sebelumnya, ['attendance_device_id' => null, self::FIELD_PIN => null]);
        }

        if ($erpEmployee) {
            $pin = (string) $fp->machine_userid;
            $klien->updateDocument('Employee', $erpEmployee, ['attendance_device_id' => $pin, self::FIELD_PIN => $pin]);
        }

        Cache::forget('pemetaan-absensi:v1:employee');
    }

    /**
     * Pratinjau sinkron dari ERP: Employee yang punya ID Mesin Absensi dan apa
     * yang akan terjadi pada tabel lokal (baru / diperbarui / sama / bentrok).
     *
     * @return array<int, array{pin: string, employee: string, nama: string, status: string, aksi: string}>
     */
    public function pratinjauSinkron(): array
    {
        $lokal = FingerprintEmployee::all()->keyBy('machine_userid');
        $pinDipakai = [];
        $baris = [];

        foreach ($this->daftarEmployeeErp(true) as $e) {
            $pin = trim((string) ($e[self::FIELD_PIN] ?? '')) ?: trim((string) ($e['attendance_device_id'] ?? ''));

            if ($pin === '' || ! ctype_digit($pin)) {
                continue;
            }

            if (isset($pinDipakai[$pin])) {
                $aksi = 'bentrok: PIN sudah dipakai '.$pinDipakai[$pin];
            } else {
                $pinDipakai[$pin] = $e['employee_name'];
                $fp = $lokal[(int) $pin] ?? null;
                $aktif = ($e['status'] ?? 'Active') === 'Active';
                $aksi = ! $fp ? 'baru'
                    : (($fp->erp_employee === $e['name'] && $fp->name === $e['employee_name'] && $fp->aktif === $aktif) ? 'sama'
                    : ($fp->erp_employee && $fp->erp_employee !== $e['name'] ? 'ganti dari '.$fp->erp_employee_name : 'diperbarui'));
            }

            $baris[] = ['pin' => $pin, 'employee' => $e['name'], 'nama' => $e['employee_name'], 'status' => $e['status'] ?? '', 'aksi' => $aksi];
        }

        usort($baris, fn ($a, $b) => (int) $a['pin'] <=> (int) $b['pin']);

        return $baris;
    }

    /**
     * Tarik daftar karyawan mesin dari ERP: setiap Employee yang punya ID Mesin
     * Absensi (atau Attendance Device ID) menjadi baris fingerprint_employees
     * yang langsung terpetakan. Status Active menentukan kolom aktif.
     *
     * @return array{baru: int, diperbarui: int, bentrok: array<int, string>}
     */
    public function sinkronDariErp(): array
    {
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'bentrok' => []];

        foreach ($this->pratinjauSinkron() as $b) {
            if (str_starts_with($b['aksi'], 'bentrok')) {
                $hasil['bentrok'][] = "PIN {$b['pin']} {$b['nama']}: {$b['aksi']}.";

                continue;
            }

            if ($b['aksi'] === 'sama') {
                continue;
            }

            FingerprintEmployee::where('erp_employee', $b['employee'])
                ->where('machine_userid', '!=', (int) $b['pin'])
                ->update(['erp_employee' => null, 'erp_employee_name' => null]);

            $fp = FingerprintEmployee::firstOrNew(['machine_userid' => (int) $b['pin']]);
            $baru = ! $fp->exists;

            $fp->fill([
                'badge_number' => $fp->badge_number ?: $b['pin'],
                'name' => $b['nama'],
                'erp_employee' => $b['employee'],
                'erp_employee_name' => $b['nama'],
                'aktif' => $b['status'] === 'Active',
            ])->save();

            $baru ? $hasil['baru']++ : $hasil['diperbarui']++;
        }

        return $hasil;
    }

    /**
     * Pastikan custom field PIN ada di Employee ERP (dibuat dari
     * resources/erp/custom-field/employee-id_mesin_absensi.json bila belum ada).
     * Mengembalikan true bila baru dibuat.
     */
    public function pastikanCustomField(): bool
    {
        $klien = $this->auth->klien();
        $ada = $klien->getResource('Custom Field', [['dt', '=', 'Employee'], ['fieldname', '=', self::FIELD_PIN]], ['name'], 1);

        if ($ada) {
            return false;
        }

        $definisi = json_decode((string) file_get_contents(resource_path('erp/custom-field/employee-'.self::FIELD_PIN.'.json')), true);
        unset($definisi['doctype']);
        $klien->createDocument('Custom Field', $definisi);

        return true;
    }

    protected function normalkan(?string $nama): string
    {
        $nama = Str::ascii((string) $nama);
        $nama = preg_replace('/[^a-z0-9 ]+/', ' ', strtolower($nama));

        return trim(preg_replace('/\s+/', ' ', $nama));
    }
}
