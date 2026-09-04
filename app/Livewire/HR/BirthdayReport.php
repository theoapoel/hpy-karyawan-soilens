<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\UlangTahunService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Laporan ulang tahun karyawan: daftar per bulan dan ikhtisar setahun.
 */
class BirthdayReport extends Component
{
    #[Url(as: 'bulan')]
    public int $bulan;

    #[Url(as: 'tahun')]
    public int $tahun;

    #[Url(as: 'departemen', except: '')]
    public string $department = '';

    #[Url(as: 'cari', except: '')]
    public string $cari = '';

    /** bulan | tahun */
    #[Url(as: 'tampilan', except: 'bulan')]
    public string $tampilan = 'bulan';

    public bool $siap = false;

    public ?string $galat = null;

    public function mount(): void
    {
        $this->bulan ??= (int) now()->month;
        $this->tahun ??= (int) now()->year;
        $this->bulan = max(1, min(12, $this->bulan));
        $this->tahun = max(2000, min(2100, $this->tahun));

        if (! in_array($this->tampilan, ['bulan', 'tahun'], true)) {
            $this->tampilan = 'bulan';
        }
    }

    public function muat(): void
    {
        $this->siap = true;
    }

    public function updated(): void
    {
        $this->galat = null;
        unset($this->laporan, $this->ikhtisar, $this->daftarDepartemen);
    }

    public function bulanSebelumnya(): void
    {
        $this->pindah(Carbon::create($this->tahun, $this->bulan, 1)->subMonth());
    }

    public function bulanBerikutnya(): void
    {
        $this->pindah(Carbon::create($this->tahun, $this->bulan, 1)->addMonth());
    }

    public function bulanIni(): void
    {
        $this->pindah(now());
    }

    public function pilihBulan(int $bulan): void
    {
        $this->bulan = max(1, min(12, $bulan));
        $this->tampilan = 'bulan';
        $this->updated();
    }

    protected function pindah(Carbon $acuan): void
    {
        $this->bulan = (int) $acuan->month;
        $this->tahun = (int) $acuan->year;
        $this->updated();
    }

    public function ubahTampilan(string $tampilan): void
    {
        if (in_array($tampilan, ['bulan', 'tahun'], true)) {
            $this->tampilan = $tampilan;
            $this->updated();
        }
    }

    public function segarkan(UlangTahunService $layanan): void
    {
        $layanan->lupakan();
        $this->updated();
    }

    public function cetak(): void
    {
        $this->dispatch('cetak-siap');
    }

    /* ---------------------------------------------------------------------
     | Data turunan
     |-------------------------------------------------------------------- */

    #[Computed]
    public function laporan(): ?array
    {
        if (! $this->siap) {
            return null;
        }

        try {
            $laporan = app(UlangTahunService::class)->bulanan($this->tahun, $this->bulan, $this->department ?: null);
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();

            return null;
        }

        if ($this->cari !== '') {
            $kata = mb_strtolower(trim($this->cari));
            $laporan['baris'] = array_values(array_filter(
                $laporan['baris'],
                fn ($b) => str_contains(mb_strtolower($b['nama'].' '.$b['id'].' '.($b['departemen'] ?? '').' '.($b['jabatan'] ?? '')), $kata),
            ));
        }

        return $laporan;
    }

    /** Baris bulan ini dikelompokkan per tanggal. */
    #[Computed]
    public function perTanggal(): array
    {
        $kelompok = [];

        foreach ($this->laporan['baris'] ?? [] as $b) {
            $kelompok[$b['tanggal']][] = $b;
        }

        return $kelompok;
    }

    #[Computed]
    public function ikhtisar(): array
    {
        if (! $this->siap || $this->tampilan !== 'tahun') {
            return [];
        }

        try {
            return app(UlangTahunService::class)->tahunan($this->tahun, $this->department ?: null);
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();

            return [];
        }
    }

    #[Computed]
    public function daftarDepartemen(): array
    {
        if (! $this->siap) {
            return [];
        }

        try {
            return collect(app(UlangTahunService::class)->karyawanAktif())
                ->pluck('department')
                ->filter()
                ->unique()
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all();
        } catch (ErpException) {
            return [];
        }
    }

    public function parameterUnduh(): array
    {
        return array_filter(['bulan' => $this->bulan, 'tahun' => $this->tahun, 'departemen' => $this->department ?: null]);
    }

    public function render()
    {
        return view('livewire.hr.birthday-report');
    }
}
