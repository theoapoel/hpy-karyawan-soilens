<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;
use Illuminate\Support\Facades\Cache;

/**
 * Layanan generik modul ERP HPY (Performance, Recruitment, Lifecycle,
 * Training, Loans, Payroll). Perilaku tiap modul ditentukan oleh
 * config/modul_erp.php.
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

    /**
     * Daftar tabel anak pada formulir. Konfigurasi lama memakai satu tabel
     * (array dengan kunci 'field'); konfigurasi baru boleh berupa daftar tabel.
     */
    public static function tabelAnakForm(array $konfig): array
    {
        $anak = $konfig['anak_form'] ?? null;

        if (! $anak) {
            return [];
        }

        return isset($anak['field']) ? [$anak] : array_values($anak);
    }

    /** Grup menu berikut modul (dan tautan khusus) yang boleh dilihat pengguna. */
    public static function grupUntuk($pengguna): array
    {
        $hasil = [];

        foreach (config('modul_erp.grup', []) as $kode => $grup) {
            $modul = array_values(array_filter(
                $grup['modul'],
                fn ($slug) => self::bolehLihat($pengguna, self::konfigurasi($slug))
            ));

            $tautan = array_values(array_filter(
                $grup['tautan'] ?? [],
                fn ($t) => $pengguna && ($t['peran'] === null || in_array($pengguna->role, $t['peran'], true))
            ));

            if ($modul || $tautan) {
                $hasil[$kode] = ['label' => $grup['label'], 'icon' => $grup['icon'], 'modul' => $modul, 'tautan' => $tautan];
            }
        }

        return $hasil;
    }

    public static function bolehLihat($pengguna, ?array $konfig): bool
    {
        if (! $konfig || ! $pengguna) {
            return false;
        }

        if (($konfig['peran'] !== null && ! in_array($pengguna->role, $konfig['peran'], true))) {
            return false;
        }

        // Sebagian doctype (mis. Loan* sebelum Frappe HR memisahkan app Lending,
        // atau Flexible Benefit) tidak ada di semua server ERP HPY. Modul
        // disembunyikan otomatis dari menu bila doctype-nya tidak tersedia,
        // tanpa perlu diedit manual per server.
        return app(self::class)->doctypeTersedia($konfig['doctype']);
    }

    /**
     * Doctype tersedia di server ERP yang sedang aktif? Dicache per server
     * (URL) selama 1 hari karena daftar doctype jarang berubah.
     */
    public function doctypeTersedia(string $doctype): bool
    {
        return Cache::remember($this->kunciCache('doctype-ada:'.md5($doctype)), now()->addDay(), function () use ($doctype) {
            try {
                $hasil = $this->erp()->callMethod('frappe.desk.form.load.getdoctype', ['doctype' => $doctype]);

                return (bool) collect($hasil['docs'] ?? [])->firstWhere('name', $doctype);
            } catch (ErpException $e) {
                return false;
            }
        });
    }

    public static function bolehMembuat($pengguna, array $konfig): bool
    {
        if (empty($konfig['form'])) {
            return false;
        }

        $peran = $konfig['form_peran'] ?? null;

        return $peran === null || in_array($pengguna->role, $peran, true);
    }

    /** Boleh mengubah dokumen draf (docstatus 0) lewat formulir yang sama. */
    public static function bolehMengubah($pengguna, array $konfig, array $dokumen): bool
    {
        if (empty($konfig['form']) || (int) ($dokumen['docstatus'] ?? 0) !== 0) {
            return false;
        }

        $peran = $konfig['ubah_peran'] ?? null;

        return $peran !== null && in_array($pengguna->role, $peran, true);
    }

    public static function bolehUbahStatus($pengguna, array $konfig): bool
    {
        $aksi = $konfig['aksi_status'] ?? null;

        return $aksi && in_array($pengguna->role, $aksi['peran'], true);
    }

    /**
     * Aksi dokumen (ajukan/batalkan/hapus) yang boleh dijalankan pengguna
     * pada dokumen tertentu, sesuai docstatus saat ini.
     *
     * @return array<string, string>  [kode aksi => label tombol]
     */
    public static function aksiDokumenUntuk($pengguna, array $konfig, array $dokumen): array
    {
        $hasil = [];
        $docstatus = (int) ($dokumen['docstatus'] ?? 0);

        $syaratDocstatus = ['ajukan' => [0], 'batalkan' => [1], 'hapus' => [0, 2]];
        $labelBawaan = ['ajukan' => 'Ajukan (Submit)', 'batalkan' => 'Batalkan', 'hapus' => 'Hapus'];

        foreach ($konfig['aksi_dokumen'] ?? [] as $kode => $aturan) {
            if (! isset($syaratDocstatus[$kode]) || ! in_array($docstatus, $syaratDocstatus[$kode], true)) {
                continue;
            }

            $peran = $aturan['peran'] ?? null;

            if ($peran === null || in_array($pengguna->role, $peran, true)) {
                $hasil[$kode] = $aturan['label'] ?? $labelBawaan[$kode];
            }
        }

        return $hasil;
    }

    /**
     * Tombol metode server (mis. "Ambil Karyawan" pada Payroll Entry) yang
     * tersedia untuk pengguna pada dokumen tertentu.
     */
    public static function aksiMetodeUntuk($pengguna, array $konfig, array $dokumen): array
    {
        $hasil = [];

        foreach ($konfig['aksi_metode'] ?? [] as $aksi) {
            $peran = $aksi['peran'] ?? null;

            if ($peran !== null && ! in_array($pengguna->role, $peran, true)) {
                continue;
            }

            if (! self::syaratTerpenuhi($aksi['syarat'] ?? [], $dokumen)) {
                continue;
            }

            $hasil[] = $aksi;
        }

        return $hasil;
    }

    /** Periksa syarat [['field' => ..., 'nilai' => ...], ...] terhadap dokumen. */
    public static function syaratTerpenuhi(array $syarat, array $dokumen): bool
    {
        foreach ($syarat as $s) {
            $nilai = $dokumen[$s['field']] ?? null;
            $harap = $s['nilai'];

            $harapan = array_map('strval', is_array($harap) ? $harap : [$harap]);

            if (! in_array((string) ($nilai ?? ''), $harapan, true)) {
                return false;
            }
        }

        return true;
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

    /** Perbarui dokumen draf dengan isian formulir. */
    public function ubah(array $konfig, string $nomor, array $data): array
    {
        $muatan = $this->lengkapiKhusus($konfig, $data);

        return $this->erp()->updateDocument($konfig['doctype'], $nomor, $muatan);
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

    /**
     * Jalankan aksi dokumen: ajukan (submit), batalkan (cancel), atau hapus.
     * Submit/cancel dilakukan dengan mengubah docstatus; ERP menjalankan
     * validasi dan hook yang sama seperti dari desk.
     */
    public function aksiDokumen(array $konfig, string $nomor, string $aksi): void
    {
        match ($aksi) {
            'ajukan' => $this->erp()->updateDocument($konfig['doctype'], $nomor, ['docstatus' => 1]),
            'batalkan' => $this->erp()->updateDocument($konfig['doctype'], $nomor, ['docstatus' => 2]),
            'hapus' => $this->erp()->deleteDocument($konfig['doctype'], $nomor),
            default => throw new ErpException('Aksi dokumen tidak dikenal.'),
        };
    }

    /**
     * Jalankan metode server milik dokumen (run_doc_method). Bila konfigurasi
     * aksi menyebutkan 'simpan_field', field tersebut diambil dari dokumen
     * hasil metode dan disimpan kembali (metode yang hanya mengubah memori,
     * mis. fill_employee_details pada Payroll Entry).
     *
     * @return string|null  Pesan balasan server (bila ada).
     */
    public function jalankanMetode(array $konfig, string $nomor, array $aksi): ?string
    {
        $balasan = $this->erp()->callMethod('run_doc_method', [
            'dt' => $konfig['doctype'],
            'dn' => $nomor,
            'method' => $aksi['metode'],
        ], 'POST');

        if (! empty($aksi['simpan_field'])) {
            $dokumen = $balasan['docs'][0] ?? null;

            if (! is_array($dokumen)) {
                throw new ErpException('ERP HPY tidak mengembalikan dokumen hasil metode '.$aksi['metode'].'.');
            }

            $muatan = [];

            foreach ($aksi['simpan_field'] as $field) {
                if (array_key_exists($field, $dokumen)) {
                    $muatan[$field] = is_array($dokumen[$field])
                        ? array_map(fn ($b) => collect($b)->except(['name', 'owner', 'creation', 'modified', 'modified_by', 'parent', 'parentfield', 'parenttype', 'idx', 'docstatus', 'doctype'])->all(), $dokumen[$field])
                        : $dokumen[$field];
                }
            }

            $this->erp()->updateDocument($konfig['doctype'], $nomor, $muatan);
        }

        $pesan = $balasan['message'] ?? null;

        return is_string($pesan) ? trim(strip_tags($pesan)) : null;
    }

    /**
     * Dokumen modul lain yang merujuk ke dokumen ini (mis. Slip Gaji pada
     * sebuah Payroll Entry). Konfigurasi: 'terkait' => [['modul', 'field', 'label']].
     */
    public function terkait(array $konfig, string $nomor): array
    {
        $hasil = [];

        foreach ($konfig['terkait'] ?? [] as $t) {
            $konfigLain = self::konfigurasi($t['modul']);

            if (! $konfigLain) {
                continue;
            }

            try {
                $daftar = $this->daftar($konfigLain, [$t['field'] => $nomor], 1, $t['batas'] ?? 100);
                $hasil[] = ['label' => $t['label'], 'konfig' => $konfigLain, 'data' => $daftar['data'], 'total' => $daftar['total'], 'galat' => null];
            } catch (ErpException $e) {
                $hasil[] = ['label' => $t['label'], 'konfig' => $konfigLain, 'data' => [], 'total' => 0, 'galat' => $e->getMessage()];
            }
        }

        return $hasil;
    }

    /* ---------------------------------------------------------------------
     | Data pendukung
     |-------------------------------------------------------------------- */

    /**
     * Opsi field bertipe link: [name => label]. Dicache 10 menit.
     *
     * @param  array  $filter  Filter ERP tambahan, mis. [['is_group', '=', 0]].
     */
    public function opsiLink(string $doctype, ?string $labelField = null, array $filter = []): array
    {
        $kunci = $this->kunciCache('opsi-link:'.md5($doctype.'|'.$labelField.'|'.json_encode($filter)));

        return Cache::remember($kunci, now()->addMinutes(10), function () use ($doctype, $labelField, $filter) {
            $fields = $labelField ? ['name', $labelField] : ['name'];

            try {
                $baris = $this->erp()->getResource($doctype, $filter, $fields, 500, 0, 'modified desc');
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

    /**
     * Terjemahkan placeholder nilai bawaan:
     *  @employee, @company, @today, @now, @user, @currency,
     *  @company.<field> (nilai field pada dokumen Company).
     */
    protected function nilaiBawaan(array $konfig, $pengguna): array
    {
        $hasil = [];
        $company = $pengguna->company ?: $this->companyBawaan();

        foreach ($konfig['bawaan'] ?? [] as $field => $nilai) {
            if (is_string($nilai) && str_starts_with($nilai, '@company.')) {
                $hasil[$field] = $this->fieldCompany($company, substr($nilai, 9));

                continue;
            }

            $hasil[$field] = match ($nilai) {
                '@employee' => $pengguna->employee_id,
                '@company' => $company,
                '@currency' => $this->fieldCompany($company, 'default_currency') ?: 'IDR',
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

    /**
     * Kunci cache diikat ke URL server ERP agar nilai (mis. nama perusahaan)
     * tidak terbawa saat ERP_API_URL diarahkan ke server lain.
     */
    protected function kunciCache(string $bagian): string
    {
        return 'erp:'.substr(md5(config('erp.url')), 0, 8).':'.$bagian;
    }

    /** Perusahaan pertama pada ERP HPY sebagai cadangan nilai company. */
    protected function companyBawaan(): ?string
    {
        return Cache::remember($this->kunciCache('company-bawaan'), now()->addDay(), function () {
            try {
                $baris = $this->erp()->getResource('Company', [], ['name'], 1, 0, 'creation asc');

                return $baris[0]['name'] ?? null;
            } catch (ErpException $e) {
                return null;
            }
        });
    }

    /** Nilai satu field pada dokumen Company (dicache 1 jam). */
    protected function fieldCompany(?string $company, string $field): mixed
    {
        if (! $company) {
            return null;
        }

        $dokumen = Cache::remember($this->kunciCache('company:'.md5($company)), now()->addHour(), function () use ($company) {
            try {
                return $this->erp()->getDocument('Company', $company);
            } catch (ErpException $e) {
                return [];
            }
        });

        return $dokumen[$field] ?? null;
    }

    /**
     * Pelengkap khusus per doctype yang tidak bisa dinyatakan lewat config:
     *  - Appraisal: salin daftar KRA dari template agar validasi bobot lolos.
     *  - Job Offer: isi nama & email pelamar dari dokumen Job Applicant.
     *  - Salary Structure Assignment: salin company & mata uang dari struktur gaji.
     *  - Salary Structure / Salary Slip: pastikan mata uang terisi.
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

        if ($konfig['doctype'] === 'Salary Structure Assignment' && ! empty($muatan['salary_structure'])) {
            $struktur = $this->erp()->getDocument('Salary Structure', $muatan['salary_structure']);
            $muatan['company'] = $struktur['company'] ?? ($muatan['company'] ?? null);
            $muatan['currency'] = $struktur['currency'] ?? ($muatan['currency'] ?? null);
        }

        // Baris komponen gaji: abaikan baris kosong, normalkan centang & angka.
        foreach (['earnings', 'deductions'] as $tabel) {
            if (isset($muatan[$tabel]) && is_array($muatan[$tabel])) {
                $muatan[$tabel] = collect($muatan[$tabel])
                    ->filter(fn ($b) => ! empty($b['salary_component']))
                    ->map(function ($b) {
                        $b['amount_based_on_formula'] = ! empty($b['amount_based_on_formula']) ? 1 : 0;

                        if ($b['amount_based_on_formula'] === 0) {
                            unset($b['formula']);
                        }

                        return $b;
                    })
                    ->values()->all();
            }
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

    /** Label & warna docstatus ERP (0 draf, 1 diajukan, 2 dibatalkan). */
    public static function docstatus(mixed $docstatus): array
    {
        return match ((int) $docstatus) {
            1 => ['label' => 'Diajukan', 'warna' => 'success'],
            2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
            default => ['label' => 'Draf', 'warna' => 'slate'],
        };
    }
}
