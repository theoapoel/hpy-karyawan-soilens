<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\EmployeeService;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tabel daftar karyawan dengan pencarian dan penyaringan.
 */
class EmployeeTable extends Component
{
    #[Url(as: 'cari', except: '')]
    public string $cari = '';

    #[Url(as: 'status', except: 'Active')]
    public string $status = 'Active';

    #[Url(as: 'departemen', except: '')]
    public string $department = '';

    #[Url(as: 'jabatan', except: '')]
    public string $designation = '';

    #[Url(as: 'jenis', except: '')]
    public string $employment_type = '';

    #[Url(as: 'hlm', except: 1)]
    public int $halaman = 1;

    public int $perHalaman = 15;

    public array $data = [];

    public int $total = 0;

    public ?string $galat = null;

    public bool $siap = false;

    public function muat(EmployeeService $karyawan): void
    {
        $this->siap = false;
        $this->galat = null;

        try {
            $hasil = $karyawan->daftar([
                'cari' => $this->cari,
                'status' => $this->status,
                'department' => $this->department,
                'designation' => $this->designation,
                'employment_type' => $this->employment_type,
            ], $this->halaman, $this->perHalaman);

            $this->data = $hasil['data'];
            $this->total = $hasil['total'];
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
            $this->data = [];
            $this->total = 0;
        }

        $this->siap = true;
    }

    public function updated(string $properti): void
    {
        if (in_array($properti, ['cari', 'status', 'department', 'designation', 'employment_type'], true)) {
            $this->halaman = 1;
        }

        $this->muat(app(EmployeeService::class));
    }

    public function keHalaman(int $halaman): void
    {
        $this->halaman = max(1, min($halaman, $this->totalHalaman));
        $this->muat(app(EmployeeService::class));
    }

    public function bersihkanFilter(): void
    {
        $this->reset(['cari', 'department', 'designation', 'employment_type']);
        $this->status = 'Active';
        $this->halaman = 1;
        $this->muat(app(EmployeeService::class));
    }

    public function getTotalHalamanProperty(): int
    {
        return max(1, (int) ceil($this->total / $this->perHalaman));
    }

    public function render(EmployeeService $karyawan)
    {
        return view('livewire.hr.employee-table', [
            // Pilihan penyaring diambil dari nilai yang dipakai karyawan, bukan master ERP.
            'daftarDepartemen' => $this->siap ? $karyawan->departemenTerpakai() : [],
            'daftarJabatan' => $this->siap ? $karyawan->jabatanTerpakai() : [],
            // Jenis kepegawaian diambil dari master ERP (Employment Type).
            'daftarJenisKepegawaian' => $this->siap ? $karyawan->jenisKepegawaian() : [],
        ]);
    }
}
