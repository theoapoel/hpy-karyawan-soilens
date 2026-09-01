<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;
use Illuminate\Support\Facades\Cache;

/**
 * Layanan generik modul ERP HPY (Performance, Recruitment, Lifecycle,
 * Training, Loans). Perilaku tiap modul ditentukan oleh config/modul_erp.php.
 */
class ModulErpService
{
    public function __construct(protected ErpAuthService $auth) {}

    protected function erp(): ErpClient
    {
        return $this->auth->klien();
    }

    /* ---------------------------------------------------------------------
     | Konfigurasi
     |-------------------------------------------------------------------- */

    /** Konfigurasi satu modul berdasarkan slug; null bila tidak dikenal. */
    public static function konfigurasi(string $slug): ?array
    {
        $konfig = config("modul_erp.modul.$slug");

        return $konfig ? $konfig + ['slug' => $slug] : null;
    }

    /** Grup menu berikut modul yang boleh dilihat pengguna tertentu. */
    public static function grupUntuk($pengguna): array
    {
        $hasil = [];

        foreach (config('modul_erp.grup', []) as $kode => $grup) {
            $modul = array_values(array_filter(
                $grup['modul'],
                fn ($slug) => self::bolehLihat($pengguna, self::konfigurasi($slug))
            ));

            if ($modul) {
                $hasil[$kode] = ['label' => $grup['label'], 'icon' => $grup['icon'], 'modul' => $modul];
            }
        }

        return $hasil;
    }

    public static function bolehLihat($pengguna, ?array $konfig): bool
    {
        if (! $konfig || ! $pengguna) {
            return false;
        }

        return $konfig['peran'] === null || in_array($pengguna->role, $konfig['peran'], true);
    }

    public static function bolehMembuat($pengguna, array $konfig): bool
    {
        if (empty($konfig['form'])) {
            return false;
        }

        $peran = $konfig['form_peran'] ?? null;

        return $peran === null || in_array($pengguna->role, $peran, true);
    }

    public static function bolehUbahStatus($pengguna, array $konfig): bool
    {
        $aksi = $konfig['aksi_status'] ?? null;

        return $aksi && in_array($pengguna->role, $aksi['peran'], true);
    }

    /* ---------------------------------------------------------------------
     | Operasi data
     |-------------------------------------------------------------------- */

    /**
     * Daftar dokumen sebuah modul.
     *
     * @return array{data: array, total: int}
     */
    public function daftar(array $konfig, array $filter = [], int $halaman = 1, int $perHalaman = 15): array
    {
        $kondisi = [];

        foreach ($filter as $field => $nilai) {
            if ($nilai !== null && $nilai !== '') {
                $kondisi[] = [$field, '=', $nilai];
            }
        }

        $fields = collect($konfig['kolom'])->pluck('field')
            ->merge(['name'])
            ->merge($konfig['field_tambahan'] ?? [])
            ->when(isset($konfig['status']), fn ($c) => $c->push($konfig['status']['field']))
            ->when(isset($konfig['milik_karyawan']), fn ($c) => $c->push($konfig['milik_karyawan']))
            ->push('docstatus')
            ->unique()->values()->all();

        $total = $this->erp()->countResource($konfig['doctype'], $kondisi);

        $data = $this->erp()->getResource(
            $konfig['doctype'],
            $kondisi,
            $fields,
            $perHalaman,
            ($halaman - 1) * $perHalaman,
            $konfig['urut'] ?? 'modified desc',
        );

        return ['data' => $data, 'total' => $total];
    }

    /** Dokumen lengkap beserta tabel anaknya. */
    public function detail(array $konfig, string $nomor): array
    {
        return $this->erp()->getDocument($konfig['doctype'], $nomor);
    }

    /** Buat dokumen baru dari isian formulir + nilai bawaan modul. */
    public function buat(array $konfig, array $data, $pengguna): array
    {
        $muatan = array_merge($this->nilaiBawaan($konfig, $pengguna), $data);
        $muatan = $this->lengkapiKhusus($konfig, $muatan);

        return $this->erp()->createDocument($konfig['doctype'], $muatan);
    }

    /** Ubah nilai field status dokumen (mis. persetujuan pinjaman). */
    public function ubahStatus(array $konfig, string $nomor, string $status): array
    {
        $aksi = $konfig['aksi_status'] ?? null;

        if (! $aksi || ! array_key_exists($status, $aksi['pilihan'])) {
            throw new ErpException('Perubahan status ini tidak diizinkan.');
        }

        $fieldStatus = $konfig['status']['field'] ?? 'status';

        return $this->erp()->updateDocument($konfig['doctype'], $nomor, [$fieldStatus => $status]);
    }

    /* ---------------------------------------------------------------------
     | Data pendukung
     |-------------------------------------------------------------------- */

    /**
     * Opsi field bertipe link: [name => label]. Dicache 10 menit.
     */
    public function opsiLink(string $doctype, ?string $labelField = null): array
    {
        $kunci = 'erp:opsi-link:'.md5($doctype.'|'.$labelField);

        return Cache::remember($kunci, now()->addMinutes(10), function () use ($doctype, $labelField) {
            $fields = $labelField ? ['name', $labelField] : ['name'];

            try {
                $baris = $this->erp()->getResource($doctype, [], $fields, 500, 0, 'modified desc');
            } catch (ErpException $e) {
                return [];
            }

            $hasil = [];

            foreach ($baris as $b) {
                $label = $labelField && ! empty($b[$labelField]) && $b[$labelField] !== $b['name']
                    ? $b['name'].' — '.$b[$labelField]
                    : $b['name'];
                $hasil[$b['name']] = $label;
            }

            asort($hasil, SORT_NATURAL | SORT_FLAG_CASE);

            return $hasil;
        });
    }

    /* ---------------------------------------------------------------------
     | Internal
     |-------------------------------------------------------------------- */

    /** Terjemahkan placeholder nilai bawaan (@employee, @company, dst.). */
    protected function nilaiBawaan(array $konfig, $pengguna): array
    {
        $hasil = [];

        foreach ($konfig['bawaan'] ?? [] as $field => $nilai) {
            $hasil[$field] = match ($nilai) {
                '@employee' => $pengguna->employee_id,
                '@company' => $pengguna->company ?: $this->companyBawaan(),
                '@today' => now()->toDateString(),
                '@now' => now()->toDateTimeString(),
                '@user' => $pengguna->email,
                default => $nilai,
            };
        }

        // Pastikan company selalu terisi bila modul memerlukannya.
        if (array_key_exists('company', $hasil) && blank($hasil['company'])) {
            $hasil['company'] = $this->companyBawaan();
        }

        return $hasil;
    }

    /** Perusahaan pertama pada ERP HPY sebagai cadangan nilai company. */
    protected function companyBawaan(): ?string
    {
        return Cache::remember('erp:company-bawaan', now()->addDay(), function () {
            try {
                $baris = $this->erp()->getResource('Company', [], ['name'], 1, 0, 'creation asc');

                return $baris[0]['name'] ?? null;
            } catch (ErpException $e) {
                return null;
            }
        });
    }

    /**
     * Pelengkap khusus per doctype yang tidak bisa dinyatakan lewat config:
     *  - Appraisal: salin daftar KRA dari template agar validasi bobot lolos.
     *  - Job Offer: isi nama & email pelamar dari dokumen Job Applicant.
     */
    protected function lengkapiKhusus(array $konfig, array $muatan): array
    {
        if ($konfig['doctype'] === 'Appraisal' && ! empty($muatan['kra_template'])) {
            $template = $this->erp()->getDocument('Appraisal Template', $muatan['kra_template']);

            $muatan['goals'] = collect($template['goals'] ?? [])->map(fn ($g) => [
                'kra' => $g['kra'],
                'per_weightage' => $g['per_weightage'],
                'score' => 0,
            ])->values()->all();
        }

        $templateAktivitas = [
            'Employee Onboarding' => ['employee_onboarding_template', 'Employee Onboarding Template'],
            'Employee Separation' => ['employee_separation_template', 'Employee Separation Template'],
        ][$konfig['doctype']] ?? null;

        if ($templateAktivitas && ! empty($muatan[$templateAktivitas[0]])) {
            $template = $this->erp()->getDocument($templateAktivitas[1], $muatan[$templateAktivitas[0]]);

            $muatan['activities'] = collect($template['activities'] ?? [])->map(fn ($a) => collect($a)->only([
                'activity_name', 'user', 'role', 'description', 'required_for_employee_creation', 'task_weight',
            ])->all())->values()->all();
        }

        if ($konfig['doctype'] === 'Job Offer' && ! empty($muatan['job_applicant'])) {
            $pelamar = $this->erp()->getDocument('Job Applicant', $muatan['job_applicant']);
            $muatan['applicant_name'] = $pelamar['applicant_name'] ?? $muatan['job_applicant'];
            $muatan['applicant_email'] = $pelamar['email_id'] ?? null;
        }

        return $muatan;
    }

    /* ---------------------------------------------------------------------
     | Bantuan tampilan
     |-------------------------------------------------------------------- */

    public static function labelStatus(array $konfig, ?string $status): string
    {
        return $konfig['status']['peta'][$status]['label'] ?? ($status ?: '—');
    }

    public static function warnaStatus(array $konfig, ?string $status): string
    {
        return $konfig['status']['peta'][$status]['warna'] ?? 'slate';
    }
}
