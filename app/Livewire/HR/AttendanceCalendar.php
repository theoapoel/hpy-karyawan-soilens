<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Livewire\Concerns\MemakaiRentangTanggal;
use App\Services\Erp\AttendanceService;
use App\Services\Erp\EmployeeService;
use App\Services\Erp\HolidayService;
use App\Services\Erp\LaporanKehadiranService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kalender kehadiran: sebulan penuh atau rentang tanggal bebas (Dari – Sampai).
 */
class AttendanceCalendar extends Component
{
    use MemakaiRentangTanggal;

    #[Url(as: 'bulan')]
    public int $bulan;

    #[Url(as: 'tahun')]
    public int $tahun;

    /** Rentang tanggal kalender (Y-m-d). Pilihan bulan menyetelnya menjadi sebulan penuh. */
    #[Url(as: 'dari', except: '')]
    public string $dari = '';

    #[Url(as: 'sampai', except: '')]
    public string $sampai = '';

    #[Url(as: 'karyawan', except: '')]
    public string $employee = '';

    public array $hariLibur = [];

    public array $daftarKaryawan = [];

    public ?string $galat = null;

    public bool $siap = false;

    public ?string $tanggalDipilih = null;

    public function mount(): void
    {
        $this->siapkanRentang();

        if (! auth()->user()->bolehLihatSemua()) {
            $this->employee = (string) auth()->user()->employee_id;
        }
    }

    public function muat(HolidayService $libur, EmployeeService $karyawan): void
    {
        $this->siap = false;
        $this->galat = null;

        try {
            [$dari, $sampai] = $this->rentang();

            $this->hariLibur = $libur->petaRentang($dari, $sampai);

            if (auth()->user()->bolehLihatSemua() && ! $this->daftarKaryawan) {
                $this->daftarKaryawan = $karyawan->daftar(['status' => 'Active'], 1, 300)['data'];
            }
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();
        }

        $this->siap = true;
    }

    public function updated(string $properti = ''): void
    {
        // Memilih bulan/tahun = sebulan penuh; mengubah tanggal = rentang bebas.
        if (in_array($properti, ['bulan', 'tahun'], true)) {
            $this->setelBulanPenuh();
        } elseif (in_array($properti, ['dari', 'sampai'], true)) {
            $this->rapikanRentang();
        }

        $this->tanggalDipilih = null;
        unset($this->kehadiran);

        $this->muat(app(HolidayService::class), app(EmployeeService::class));
    }

    public function bulanSebelumnya(): void
    {
        $this->pindahBulan(Carbon::create($this->tahun, $this->bulan, 1)->subMonth());
    }

    public function bulanBerikutnya(): void
    {
        $this->pindahBulan(Carbon::create($this->tahun, $this->bulan, 1)->addMonth());
    }

    public function bulanIni(): void
    {
        $this->pindahBulan(now());
    }

    protected function pindahBulan(Carbon $acuan): void
    {
        $this->bulan = (int) $acuan->month;
        $this->tahun = (int) $acuan->year;
        $this->updated('bulan');
    }

    public function pilihTanggal(string $tanggal): void
    {
        $this->tanggalDipilih = $this->tanggalDipilih === $tanggal ? null : $tanggal;
    }

    /**
     * Catatan kehadiran pada rentang yang berlaku. Disimpan di cache singkat
     * (bukan di state komponen) agar rentang panjang tidak membebani setiap
     * permintaan Livewire dan klik tanggal tidak memanggil ERP HPY lagi.
     */
    #[Computed]
    public function kehadiran(): array
    {
        if (! $this->siap) {
            return [];
        }

        $pengguna = auth()->user();
        $target = $pengguna->bolehLihatSemua() ? ($this->employee ?: null) : ($pengguna->employee_id ?: null);
        [$dari, $sampai] = $this->rentang();

        $kunci = sprintf('kalender-kehadiran:v1:%s:%s:%s:%s', $pengguna->id, $dari->toDateString(), $sampai->toDateString(), $target ?: '*');
        $ttl = max(30, (int) config('laporan_kehadiran.cache_detik', 120));

        try {
            return LaporanKehadiranService::cacheLaporan()->remember(
                $kunci,
                $ttl,
                fn () => app(AttendanceService::class)->periode($dari, $sampai, $target),
            );
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();

            return [];
        }
    }

    /** Label periode yang sedang ditampilkan, mis. "Agustus 2026" atau "26 Jul – 25 Agu 2026". */
    public function labelPeriode(): string
    {
        return LaporanKehadiranService::labelPeriode(...$this->rentang());
    }

    /** Kehadiran dikelompokkan per tanggal. */
    #[Computed]
    public function petaKehadiran(): array
    {
        return collect($this->kehadiran)->groupBy('attendance_date')->all();
    }

    /** Susunan kotak kalender dari tanggal awal sampai akhir, termasuk sel kosong sebelum hari pertama. */
    #[Computed]
    public function kotakKalender(): array
    {
        [$dari, $sampai] = $this->rentang();
        $lintasBulan = ! $dari->isSameMonth($sampai, true);
        $selKosong = ($dari->dayOfWeek + 6) % 7; // Senin sebagai kolom pertama

        $kotak = array_fill(0, $selKosong, null);

        for ($tanggal = $dari->copy(); $tanggal->lte($sampai); $tanggal->addDay()) {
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
                'hari' => (int) $tanggal->day,
                // Penanda bulan pada kotak pertama dan setiap tanggal 1 bila rentang melintasi bulan.
                'bulan' => $lintasBulan && ($tanggal->day === 1 || $tanggal->isSameDay($dari)) ? $tanggal->translatedFormat('M') : null,
                'status' => $status,
                'jumlah' => count($catatan),
                'akhir_pekan' => $tanggal->isWeekend(),
                'hari_ini' => $tanggal->isToday(),
                'libur' => $this->hariLibur[$kunci]['keterangan'] ?? null,
            ];
        }

        return $kotak;
    }

    /** Rekap jumlah per status pada rentang yang berlaku. */
    #[Computed]
    public function rekap(): array
    {
        return collect($this->kehadiran)->groupBy('status')->map->count()->sortDesc()->all();
    }

    /** Rincian catatan pada tanggal yang dipilih. */
    #[Computed]
    public function rincianTerpilih(): array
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
