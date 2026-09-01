<?php

namespace App\Livewire\HR;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\FingerprintEmployee;
use App\Services\AbsensiImportService;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Form upload file Excel dari mesin absensi (USERINFO & CHECKINOUT).
 * Hanya untuk peran HR.
 */
class ImportAbsensi extends Component
{
    use WithFileUploads;

    public ?TemporaryUploadedFile $fileUsers = null;

    public ?TemporaryUploadedFile $fileCheckinout = null;

    /** Ringkasan hasil import terakhir untuk ditampilkan. */
    public array $hasil = [];

    /** Preview isi file terpilih: ['total' => int, 'rows' => [...]] per jenis file. */
    public array $previewUsers = [];

    public array $previewCheckinout = [];

    public ?string $galat = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->bolehLihatSemua(), 403);
    }

    protected function rules(): array
    {
        return [
            'fileUsers' => ['nullable', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'fileCheckinout' => ['nullable', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ];
    }

    protected function messages(): array
    {
        return [
            'fileUsers.mimes' => 'File users harus berformat .xlsx atau .xls.',
            'fileCheckinout.mimes' => 'File checkin-out harus berformat .xlsx atau .xls.',
            'fileUsers.max' => 'Ukuran file users maksimal 10 MB.',
            'fileCheckinout.max' => 'Ukuran file checkin-out maksimal 10 MB.',
        ];
    }

    public function updatedFileUsers(): void
    {
        $this->hasil = [];
        $this->previewUsers = $this->buatPreview('fileUsers', ['USERID', 'BADGENUMBER', 'NAME', 'PRIVILEGE']);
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

        if (! $this->fileUsers && ! $this->fileCheckinout) {
            $this->galat = 'Pilih minimal satu file untuk diimport.';

            return;
        }

        try {
            if ($this->fileUsers) {
                $hasil = $import->importUsers($this->fileUsers->getRealPath());
                $this->hasil['users'] = $hasil['imported'];
            }

            if ($this->fileCheckinout) {
                $hasil = $import->importLogs($this->fileCheckinout->getRealPath());
                $this->hasil['log_baru'] = $hasil['new'];
                $this->hasil['log_duplikat'] = $hasil['duplicate'];
                $this->hasil['log_tidak_valid'] = $hasil['skipped'];

                $rekap = $import->rekapHarian();
                $this->hasil['rekap'] = $rekap['days'];
            }

            $this->reset(['fileUsers', 'fileCheckinout', 'previewUsers', 'previewCheckinout']);
            $this->dispatch('toast', type: 'success', message: 'Import data mesin absensi selesai.');
        } catch (\Throwable $e) {
            $this->galat = 'Import gagal: '.$e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.hr.import-absensi', [
            'totalKaryawan' => FingerprintEmployee::count(),
            'totalLog' => AttendanceLog::count(),
            'totalRekap' => Attendance::count(),
        ]);
    }
}
