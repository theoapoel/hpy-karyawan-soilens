<?php

namespace App\Livewire\HR;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\FingerprintEmployee;
use App\Services\AbsensiImportService;
use App\Services\KirimAbsensiService;
use App\Services\PemetaanAbsensiService;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Form upload file mesin absensi (daftar karyawan Excel, log tap Excel/attlog.dat)
 * dan pemetaan PIN mesin ke Employee ERP HPY. Hanya untuk peran HR.
 */
class ImportAbsensi extends Component
{
    use WithFileUploads;

    public ?TemporaryUploadedFile $fileCheckinout = null;

    /** Ringkasan hasil import terakhir untuk ditampilkan. */
    public array $hasil = [];

    /** Preview isi file terpilih: ['total' => int, 'rows' => [...]] per jenis file. */
    public array $previewCheckinout = [];

    public ?string $galat = null;

    /** Pemetaan PIN → Employee ERP yang sedang diedit: [id fingerprint_employee => erp_employee]. */
    public array $peta = [];

    /** Hasil pemetaan otomatis terakhir. */
    public array $hasilPeta = [];

    /** Tampilkan hanya yang belum dipetakan. */
    public bool $hanyaBelum = false;

    /** Buka daftar PIN + pemetaan manual di langkah 1. */
    public bool $tampilkanPemetaan = false;

    /** Hasil pengiriman rekap ke Attendance ERP terakhir. */
    public array $hasilKirim = [];

    /** Pratinjau sebelum kirim ke ERP (kosong = belum dipratinjau). */
    public array $pratinjauKirim = [];

    /** Pratinjau sebelum sinkron karyawan dari ERP. */
    public array $pratinjauSinkron = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->bolehLihatSemua(), 403);
        $this->muatPeta();
    }

    protected function rules(): array
    {
        return [
            'fileCheckinout' => ['nullable', 'file', 'extensions:xlsx,xls,dat,txt', 'max:10240'],
        ];
    }

    protected function messages(): array
    {
        return [
            'fileCheckinout.extensions' => 'File log tap harus berformat .xlsx, .xls, atau .dat.',
            'fileCheckinout.max' => 'Ukuran file log tap maksimal 10 MB.',
        ];
    }

    /* ---------------------------------------------------------------------
     | Kirim rekap harian → Attendance ERP
     |-------------------------------------------------------------------- */

    public function pratinjauKirim(KirimAbsensiService $kirim): void
    {
        $this->galat = null;
        $this->hasilKirim = [];

        try {
            $this->pratinjauKirim = $kirim->pratinjau();
        } catch (\Throwable $e) {
            $this->galat = 'Pratinjau gagal: '.$e->getMessage();
        }
    }

    public function batalPratinjau(): void
    {
        $this->reset(['pratinjauKirim', 'pratinjauSinkron']);
    }

    public function kirimKeErp(KirimAbsensiService $kirim): void
    {
        $this->galat = null;
        $this->hasilKirim = [];
        $this->pratinjauKirim = [];

        try {
            $this->hasilKirim = $kirim->kirim();
            $this->dispatch('toast', type: 'success', message: "{$this->hasilKirim['dikirim']} Attendance dikirim ke ERP.");
        } catch (\Throwable $e) {
            $this->galat = 'Pengiriman ke ERP gagal: '.$e->getMessage();
        }
    }

    /* ---------------------------------------------------------------------
     | Pemetaan PIN mesin → Employee ERP
     |-------------------------------------------------------------------- */

    private function muatPeta(): void
    {
        $this->peta = FingerprintEmployee::pluck('erp_employee', 'id')
            ->map(fn ($v) => (string) $v)
            ->all();
    }

    /** Pratinjau Employee ERP ber-ID mesin sebelum ditarik ke tabel lokal. */
    public function pratinjauSinkron(PemetaanAbsensiService $pemetaan): void
    {
        $this->galat = null;
        $this->hasilPeta = [];

        try {
            $this->pratinjauSinkron = $pemetaan->pratinjauSinkron();
        } catch (\Throwable $e) {
            $this->galat = 'Pratinjau sinkron gagal: '.$e->getMessage();
        }
    }

    /** Tarik karyawan mesin dari Employee ERP yang punya ID Mesin Absensi. */
    public function sinkronDariErp(PemetaanAbsensiService $pemetaan): void
    {
        $this->galat = null;
        $this->hasilPeta = [];
        $this->pratinjauSinkron = [];

        try {
            $h = $pemetaan->sinkronDariErp();
            $this->muatPeta();
            $this->hasilPeta = ['sinkron' => $h, 'gagal' => array_map(fn ($b) => ['pin' => '-', 'nama' => 'ERP', 'pesan' => $b], $h['bentrok'])];
            $this->dispatch('toast', type: 'success', message: "Sinkron ERP: {$h['baru']} PIN baru, {$h['diperbarui']} diperbarui.");
        } catch (\Throwable $e) {
            $this->galat = 'Sinkron dari ERP gagal: '.$e->getMessage();
        }
    }

    public function petakanOtomatis(PemetaanAbsensiService $pemetaan): void
    {
        $this->galat = null;

        try {
            $this->hasilPeta = $pemetaan->petakanOtomatis();
            $this->muatPeta();
            $this->dispatch('toast', type: 'success', message: "{$this->hasilPeta['dipetakan']} PIN dipetakan otomatis.");
        } catch (\Throwable $e) {
            $this->galat = 'Pemetaan otomatis gagal: '.$e->getMessage();
        }
    }

    /** Dipanggil saat pilihan Employee pada satu baris berubah. */
    public function updatedPeta(mixed $nilai, string $id, PemetaanAbsensiService $pemetaan): void
    {
        $this->galat = null;
        $fp = FingerprintEmployee::find((int) $id);

        if (! $fp) {
            return;
        }

        try {
            $pemetaan->simpan($fp, $nilai ?: null);
            $this->dispatch('toast', type: 'success', message: $nilai
                ? "PIN {$fp->machine_userid} ({$fp->name}) dipetakan ke {$fp->fresh()->erp_employee_name}."
                : "Pemetaan PIN {$fp->machine_userid} dilepas.");
        } catch (\Throwable $e) {
            $this->galat = $e->getMessage();
        }

        $this->muatPeta();
    }

    public function updatedFileCheckinout(): void
    {
        $this->hasil = [];
        $this->previewCheckinout = $this->buatPreview('fileCheckinout', ['USERID', 'CHECKTIME', 'CHECKTYPE', 'SENSORID', 'SN']);
    }

    /** Validasi file lalu baca isinya untuk preview; kolom dibatasi agar tabel ringkas. */
    private function buatPreview(string $properti, array $kolom): array
    {
        $this->galat = null;
        $this->resetValidation($properti);
        $this->validateOnly($properti);

        if (! $this->{$properti}) {
            return [];
        }

        try {
            $preview = app(AbsensiImportService::class)->preview($this->{$properti}->getRealPath());
        } catch (\Throwable $e) {
            $this->galat = 'File tidak bisa dibaca: '.$e->getMessage();
            $this->reset($properti);

            return [];
        }

        $preview['rows'] = array_map(
            fn (array $row) => array_intersect_key($row, array_flip($kolom)),
            $preview['rows'],
        );
        $preview['kolom'] = $kolom;

        return $preview;
    }

    public function import(AbsensiImportService $import): void
    {
        $this->galat = null;
        $this->hasil = [];
        $this->validate();

        if (! $this->fileCheckinout) {
            $this->galat = 'Pilih file log tap untuk diimport.';

            return;
        }

        try {
            if ($this->fileCheckinout) {
                $hasil = $import->importLogs($this->fileCheckinout->getRealPath(), $this->fileCheckinout->getClientOriginalName());
                $this->hasil['log_baru'] = $hasil['new'];
                $this->hasil['log_duplikat'] = $hasil['duplicate'];
                $this->hasil['log_tidak_valid'] = $hasil['skipped'];

                $rekap = $import->rekapHarian();
                $this->hasil['rekap'] = $rekap['days'];
            }

            $this->reset(['fileCheckinout', 'previewCheckinout']);
            $this->muatPeta();
            $this->dispatch('toast', type: 'success', message: 'Import data mesin absensi selesai.');
        } catch (\Throwable $e) {
            $this->galat = 'Import gagal: '.$e->getMessage();
        }
    }

    public function render(PemetaanAbsensiService $pemetaan, KirimAbsensiService $kirim)
    {
        $karyawanMesin = FingerprintEmployee::withCount('logs')
            ->when($this->hanyaBelum || (! $this->tampilkanPemetaan && FingerprintEmployee::belumDipetakan()->where('aktif', true)->exists()), fn ($q) => $q->belumDipetakan()->where('aktif', true))
            ->orderBy('machine_userid')
            ->get();

        try {
            $employeeErp = $pemetaan->daftarEmployeeErp();
        } catch (\Throwable $e) {
            $employeeErp = [];
            $this->galat ??= 'Daftar Employee ERP tidak bisa dimuat: '.$e->getMessage();
        }

        return view('livewire.hr.import-absensi', [
            'totalKaryawan' => FingerprintEmployee::count(),
            'totalBelumDipetakanAktif' => FingerprintEmployee::belumDipetakan()->where('aktif', true)->count(),
            'totalLog' => AttendanceLog::count(),
            'totalRekap' => Attendance::count(),
            'tapTerakhir' => optional(AttendanceLog::max('check_time'), fn ($t) => \Illuminate\Support\Carbon::parse($t)->translatedFormat('d M Y H:i')),
            'karyawanMesin' => $karyawanMesin,
            'employeeErp' => $employeeErp,
            'kirim' => $kirim->ringkasan(),
        ]);
    }
}
