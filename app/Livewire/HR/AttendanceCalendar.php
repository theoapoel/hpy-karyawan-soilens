<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Services\Erp\AttendanceService;
use App\Services\Erp\EmployeeService;
use App\Services\Erp\HolidayService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kalender kehadiran bulanan.
 */
class AttendanceCalendar extends Component
{
    #[Url(as: 'bulan')]
    public int $bulan;

    #[Url(as: 'tahun')]
    public int $tahun;

    #[Url(as: 'karyawan', except: '')]
    public string $employee = '';

    public array $kehadiran = [];

    public array $hariLibur = [];

    public array $daftarKaryawan = [];

    public ?string $galat = null;

    public bool $siap = false;

    public ?string $tanggalDipilih = null;

    public function mount(): void
    {
        $this->bulan ??= (int) now()->month;
        $this->tahun ??= (int) now()->year;

        if (! auth()->user()->bolehLihatSemua()) {
            $this->employee = (string) auth()->user()->employee_id;
        }
    }

    public function muat(AttendanceService $kehadiran, HolidayService $libur, EmployeeService $karyawan): void
    {
        $this->siap = false;
        $this->galat = null;

        try {
            $pengguna = auth()->user();
            $target = $pengguna->bolehLihatSemua() ? ($this->employee ?: null) : $pengguna->employee_id;

            $this->kehadiran = $kehadiran->bulanan($this->tahun, $this->bulan, $target);
            $this->hariLibur = $libur->petaBulanan($this->tahun, $this->bulan);

            if ($pengguna->bolehLihatSemua() && ! $this->daftarKaryawan) {
                $this->daftarKaryawan = $karyawan->daftar(['status' => 'Active'], 1, 300)['data'];
            }
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
        }

        $this->siap = true;
    }

    public function updated(): void
    {
        $this->tanggalDipilih = null;
        $this->muat(app(AttendanceService::class), app(HolidayService::class), app(EmployeeService::class));
    }

    public function bulanSebelumnya(): void
    {
        $acuan = Carbon::create($this->tahun, $this->bulan, 1)->subMonth();
        $this->bulan = (int) $acuan->month;
        $this->tahun = (int) $acuan->year;
        $this->updated();
    }

    public function bulanBerikutnya(): void
    {
        $acuan = Carbon::create($this->tahun, $this->bulan, 1)->addMonth();
        $this->bulan = (int) $acuan->month;
        $this->tahun = (int) $acuan->year;
        $this->updated();
    }

    public function bulanIni(): void
    {
        $this->bulan = (int) now()->month;
        $this->tahun = (int) now()->year;
        $this->updated();
    }

    public function pilihTanggal(string $tanggal): void
    {
        $this->tanggalDipilih = $this->tanggalDipilih === $tanggal ? null : $tanggal;
    }

    /** Kehadiran dikelompokkan per tanggal. */
    public function getPetaKehadiranProperty(): array
    {
        return collect($this->kehadiran)->groupBy('attendance_date')->all();
    }

    /** Susunan kotak kalender, termasuk sel kosong sebelum tanggal 1. */
    public function getKotakKalenderProperty(): array
    {
        $awal = Carbon::create($this->tahun, $this->bulan, 1);
        $jumlahHari = $awal->daysInMonth;
        $selKosong = ($awal->dayOfWeek + 6) % 7; // Senin sebagai kolom pertama

        $kotak = array_fill(0, $selKosong, null);

        for ($hari = 1; $hari <= $jumlahHari; $hari++) {
            $tanggal = Carbon::create($this->tahun, $this->bulan, $hari);
            $kunci = $tanggal->toDateString();
            $catatan = $this->petaKehadiran[$kunci] ?? collect();

            $status = null;

            if (count($catatan) === 1) {
                $status = $catatan[0]['status'] ?? null;
            } elseif (count($catatan) > 1) {
                $status = collect($catatan)->groupBy('status')->sortByDesc->count()->keys()->first();
            } elseif (isset($this->hariLibur[$kunci])) {
                $status = 'Holiday';
            }

            $kotak[] = [
                'tanggal' => $kunci,
                'hari' => $hari,
                'status' => $status,
                'jumlah' => count($catatan),
                'akhir_pekan' => $tanggal->isWeekend(),
                'hari_ini' => $tanggal->isToday(),
                'libur' => $this->hariLibur[$kunci]['keterangan'] ?? null,
            ];
        }

        return $kotak;
    }

    /** Rekap jumlah per status pada bulan berjalan. */
    public function getRekapProperty(): array
    {
        return collect($this->kehadiran)->groupBy('status')->map->count()->sortDesc()->all();
    }

    /** Rincian catatan pada tanggal yang dipilih. */
    public function getRincianTerpilihProperty(): array
    {
        if (! $this->tanggalDipilih) {
            return [];
        }

        return collect($this->petaKehadiran[$this->tanggalDipilih] ?? [])->all();
    }

    public function render()
    {
        return view('livewire.hr.attendance-calendar');
    }
}
