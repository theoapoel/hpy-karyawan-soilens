<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\EmployeeService;
use App\Services\Erp\KerjaHariLiburService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Laporan karyawan yang bekerja pada hari libur / akhir pekan.
 */
class HolidayWorkReport extends Component
{
    #[Url(as: 'dari')]
    public string $dari = '';

    #[Url(as: 'sampai')]
    public string $sampai = '';

    #[Url(as: 'karyawan', except: '')]
    public string $employee = '';

    #[Url(as: 'departemen', except: '')]
    public string $department = '';

    #[Url(as: 'cari', except: '')]
    public string $cari = '';

    /** rincian | karyawan | tanggal */
    #[Url(as: 'tampilan', except: 'rincian')]
    public string $tampilan = 'rincian';

    public bool $siap = false;

    public ?string $galat = null;

    public array $daftarKaryawan = [];

    public array $daftarDepartemen = [];

    public function mount(): void
    {
        if (! $this->tanggalValid($this->dari) || ! $this->tanggalValid($this->sampai)) {
            $this->dari = now()->startOfMonth()->toDateString();
            $this->sampai = now()->endOfMonth()->toDateString();
        }

        if ($this->dari > $this->sampai) {
            [$this->dari, $this->sampai] = [$this->sampai, $this->dari];
        }

        if (! in_array($this->tampilan, ['rincian', 'karyawan', 'tanggal'], true)) {
            $this->tampilan = 'rincian';
        }

        if (! auth()->user()->bolehLihatSemua()) {
            $this->employee = (string) auth()->user()->employee_id;
            $this->department = '';
        }
    }

    public function muat(EmployeeService $karyawan): void
    {
        if (auth()->user()->bolehLihatSemua()) {
            try {
                $aktif = collect($karyawan->daftar(['status' => 'Active'], 1, 500)['data']);
                $this->daftarKaryawan = $aktif->map(fn ($k) => ['id' => $k['name'], 'nama' => $k['employee_name'] ?? $k['name']])->values()->all();
                $this->daftarDepartemen = $aktif->pluck('department')->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
            } catch (ErpException $e) {
                $this->galat = $e->getMessage();
            }
        }

        $this->siap = true;
    }

    public function updated(string $properti): void
    {
        $this->galat = null;

        if (in_array($properti, ['dari', 'sampai'], true)) {
            if (! $this->tanggalValid($this->dari) || ! $this->tanggalValid($this->sampai)) {
                return;
            }

            if ($this->dari > $this->sampai) {
                [$this->dari, $this->sampai] = [$this->sampai, $this->dari];
            }

            // Batasi rentang maksimal satu tahun agar permintaan ke ERP tetap ringan.
            if (Carbon::parse($this->dari)->diffInDays(Carbon::parse($this->sampai)) > 366) {
                $this->sampai = Carbon::parse($this->dari)->addYear()->subDay()->toDateString();
            }
        }

        if ($properti === 'employee' && $this->employee !== '') {
            $this->department = '';
        }

        unset($this->laporan, $this->barisTersaring);
    }

    public function preset(string $jenis): void
    {
        [$this->dari, $this->sampai] = match ($jenis) {
            'bulan-lalu' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'kuartal' => [now()->startOfQuarter()->toDateString(), now()->endOfQuarter()->toDateString()],
            'tahun' => [now()->startOfYear()->toDateString(), now()->endOfYear()->toDateString()],
            default => [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
        };

        $this->updated('dari');
    }

    public function ubahTampilan(string $tampilan): void
    {
        if (in_array($tampilan, ['rincian', 'karyawan', 'tanggal'], true)) {
            $this->tampilan = $tampilan;
        }
    }

    public function bersihkan(): void
    {
        $this->cari = '';

        if (auth()->user()->bolehLihatSemua()) {
            $this->employee = '';
            $this->department = '';
        }

        $this->updated('employee');
    }

    public function segarkan(KerjaHariLiburService $layanan): void
    {
        $layanan->lupakan(Carbon::parse($this->dari), Carbon::parse($this->sampai), $this->target(), $this->departemenAktif());
        $this->updated('segarkan');
    }

    public function cetak(): void
    {
        $this->dispatch('cetak-siap');
    }

    #[Computed]
    public function laporan(): ?array
    {
        if (! $this->siap) {
            return null;
        }

        if (! auth()->user()->bolehLihatSemua() && ! $this->target()) {
            $this->galat = 'Akun Anda belum tertaut dengan data karyawan di ERP HPY.';

            return null;
        }

        try {
            return app(KerjaHariLiburService::class)->tercache(
                Carbon::parse($this->dari), Carbon::parse($this->sampai), $this->target(), $this->departemenAktif(),
            );
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();

            return null;
        }
    }

    /** Baris rincian setelah pencarian nama. */
    #[Computed]
    public function barisTersaring(): array
    {
        $baris = $this->laporan['baris'] ?? [];

        if ($this->cari === '') {
            return $baris;
        }

        $kata = mb_strtolower(trim($this->cari));

        return array_values(array_filter($baris, fn ($b) => str_contains(mb_strtolower($b['nama'].' '.$b['id'].' '.($b['departemen'] ?? '')), $kata)));
    }

    #[Computed]
    public function perKaryawanTersaring(): array
    {
        $ids = array_flip(array_column($this->barisTersaring, 'id'));

        return array_values(array_filter($this->laporan['per_karyawan'] ?? [], fn ($k) => isset($ids[$k['id']])));
    }

    protected function target(): ?string
    {
        $pengguna = auth()->user();

        return $pengguna->bolehLihatSemua() ? ($this->employee ?: null) : ($pengguna->employee_id ?: null);
    }

    protected function departemenAktif(): ?string
    {
        return ($this->employee !== '' || ! auth()->user()->bolehLihatSemua()) ? null : ($this->department ?: null);
    }

    protected function tanggalValid(?string $t): bool
    {
        return (bool) ($t && preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && strtotime($t) !== false);
    }

    public function parameterUnduh(): array
    {
        return array_filter(['dari' => $this->dari, 'sampai' => $this->sampai, 'karyawan' => $this->target(), 'departemen' => $this->departemenAktif()]);
    }

    public function render()
    {
        return view('livewire.hr.holiday-work-report');
    }
}
