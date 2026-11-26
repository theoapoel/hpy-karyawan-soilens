<?php

namespace App\Livewire\HR;

use App\Exceptions\ErpException;
use App\Livewire\Concerns\MemakaiRentangTanggal;
use App\Services\Erp\EmployeeService;
use App\Services\Erp\LaporanKehadiranService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Laporan kehadiran per bulan atau rentang tanggal: matriks karyawan × tanggal, ringkasan, dan grafik.
 *
 * Laporan disusun oleh LaporanKehadiranService dan disimpan di cache singkat,
 * sehingga pencarian, pengurutan, dan pergantian tampilan tidak memanggil ERP HPY.
 */
class AttendanceReport extends Component
{
    use MemakaiRentangTanggal;

    #[Url(as: 'bulan')]
    public int $bulan;

    #[Url(as: 'tahun')]
    public int $tahun;

    /** Rentang tanggal laporan (Y-m-d). Pilihan bulan menyetelnya menjadi sebulan penuh. */
    #[Url(as: 'dari', except: '')]
    public string $dari = '';

    #[Url(as: 'sampai', except: '')]
    public string $sampai = '';

    #[Url(as: 'karyawan', except: '')]
    public string $employee = '';

    #[Url(as: 'departemen', except: '')]
    public string $department = '';

    /** 'selain' = HP (bukan dari mesin), 'mesin' = mesin absen. Selalu salah satu dari keduanya. */
    #[Url(as: 'sumber', except: LaporanKehadiranService::SUMBER_BAWAAN)]
    public string $sumber = LaporanKehadiranService::SUMBER_BAWAAN;

    /** matriks | ringkasan */
    #[Url(as: 'tampilan', except: 'matriks')]
    public string $tampilan = 'matriks';

    #[Url(as: 'cari', except: '')]
    public string $cari = '';

    #[Url(as: 'urut', except: 'nama')]
    public string $urut = 'nama';

    #[Url(as: 'arah', except: 'asc')]
    public string $arah = 'asc';

    #[Url(as: 'hlm', except: 1)]
    public int $halaman = 1;

    /** ID karyawan yang rinciannya sedang dibuka. */
    public ?string $terpilih = null;

    /** Tampilkan seluruh baris tanpa paginasi (dipakai saat mencetak). */
    public bool $semuaBaris = false;

    public bool $siap = false;

    public ?string $galat = null;

    public array $daftarKaryawan = [];

    public array $daftarDepartemen = [];

    public const KOLOM_URUT = ['nama', 'departemen', 'hadir', 'cuti', 'absen', 'belum', 'terlambat', 'jam', 'persen'];

    public function mount(): void
    {
        $this->siapkanRentang();

        if (! in_array($this->tampilan, ['matriks', 'ringkasan'], true)) {
            $this->tampilan = 'matriks';
        }

        if (! in_array($this->urut, self::KOLOM_URUT, true)) {
            $this->urut = 'nama';
        }

        if (! isset(LaporanKehadiranService::SUMBER[$this->sumber])) {
            $this->sumber = LaporanKehadiranService::SUMBER_BAWAAN;
        }

        if (! auth()->user()->bolehLihatSemua()) {
            $this->employee = (string) auth()->user()->employee_id;
            $this->department = '';
        }
    }

    /** Dipanggil lewat wire:init agar halaman tampil dulu sebelum data ERP dibaca. */
    public function muat(EmployeeService $karyawan): void
    {
        $this->galat = null;

        if (auth()->user()->bolehLihatSemua()) {
            try {
                $aktif = collect($karyawan->daftar(['status' => 'Active'], 1, 500)['data']);

                $this->daftarKaryawan = $aktif
                    ->map(fn ($k) => ['id' => $k['name'], 'nama' => $k['employee_name'] ?? $k['name']])
                    ->values()
                    ->all();

                // Hanya departemen yang benar-benar dipakai karyawan, bukan seluruh master
                // Department di ERP, agar pilihan yang tampil selalu berisi data.
                $this->daftarDepartemen = $karyawan->departemenTerpakai();
            } catch (ErpException $e) {
                $this->galat = $e->getMessage();
            }
        }

        $this->siap = true;
    }

    public function updated(string $properti): void
    {
        // Memilih bulan/tahun = sebulan penuh; mengubah tanggal = rentang bebas.
        if (in_array($properti, ['bulan', 'tahun'], true)) {
            $this->setelBulanPenuh();
        } elseif (in_array($properti, ['dari', 'sampai'], true)) {
            $this->rapikanRentang();
        }

        if (in_array($properti, ['bulan', 'tahun', 'dari', 'sampai', 'employee', 'department', 'sumber', 'cari', 'urut', 'arah', 'tampilan'], true)) {
            $this->halaman = 1;
        }

        if (in_array($properti, ['bulan', 'tahun', 'dari', 'sampai', 'employee', 'department', 'sumber'], true)) {
            $this->terpilih = null;
            $this->galat = null;
        }

        if ($properti === 'employee' && $this->employee !== '') {
            $this->department = '';
        }

        unset($this->laporan, $this->pembanding, $this->barisTersaring);
    }

    /* ---------------------------------------------------------------------
     | Aksi
     |-------------------------------------------------------------------- */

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

    public function ubahTampilan(string $tampilan): void
    {
        if (in_array($tampilan, ['matriks', 'ringkasan'], true)) {
            $this->tampilan = $tampilan;
            $this->updated('tampilan');
        }
    }

    public function urutkan(string $kolom): void
    {
        if (! in_array($kolom, self::KOLOM_URUT, true)) {
            return;
        }

        if ($this->urut === $kolom) {
            $this->arah = $this->arah === 'asc' ? 'desc' : 'asc';
        } else {
            $this->urut = $kolom;
            $this->arah = in_array($kolom, ['nama', 'departemen'], true) ? 'asc' : 'desc';
        }

        $this->updated('urut');
    }

    public function keHalaman(int $halaman): void
    {
        $this->halaman = max(1, min($halaman, $this->totalHalaman));
    }

    public function pilihKaryawan(?string $id): void
    {
        $this->terpilih = $id ?: null;
    }

    /** Tampilkan seluruh baris lalu minta peramban mencetak (event cetak-siap). */
    public function cetak(): void
    {
        $this->semuaBaris = true;
        $this->terpilih = null;
        $this->dispatch('cetak-siap');
    }

    public function bersihkan(): void
    {
        $this->cari = '';
        $this->urut = 'nama';
        $this->arah = 'asc';

        $this->sumber = LaporanKehadiranService::SUMBER_BAWAAN;

        if (auth()->user()->bolehLihatSemua()) {
            $this->employee = '';
            $this->department = '';
        }

        $this->updated('employee');
    }

    /** Buang cache lalu baca ulang dari ERP HPY. */
    public function segarkan(LaporanKehadiranService $laporan): void
    {
        foreach ([$this->rentang(), $this->rentangPembanding()] as [$dari, $sampai]) {
            $laporan->lupakan($dari, $sampai, $this->target(), $this->departemenAktif(), $this->sumberAktif());
        }

        $this->galat = null;
        unset($this->laporan, $this->pembanding, $this->barisTersaring);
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

        if (! auth()->user()->bolehLihatSemua() && ! $this->target()) {
            $this->galat = 'Akun Anda belum tertaut dengan data karyawan di ERP HPY.';

            return null;
        }

        [$dari, $sampai] = $this->rentang();

        try {
            return app(LaporanKehadiranService::class)
                ->tercache($dari, $sampai, $this->target(), $this->departemenAktif(), $this->sumberAktif());
        } catch (ErpException $e) {
            $this->galat = $e->getMessage();

            return null;
        }
    }

    /** Rekap periode sebelumnya sebagai pembanding tingkat kehadiran. */
    #[Computed]
    public function pembanding(): ?array
    {
        if (! $this->laporan) {
            return null;
        }

        [$dari, $sampai] = $this->rentangPembanding();

        try {
            $lalu = app(LaporanKehadiranService::class)
                ->tercache($dari, $sampai, $this->target(), $this->departemenAktif(), $this->sumberAktif());
        } catch (ErpException) {
            return null;
        }

        return ['periode' => $lalu['periode'], 'rekap' => $lalu['rekap']];
    }

    /**
     * Periode pembanding: bulan sebelumnya untuk sebulan penuh, selain itu
     * rentang sama panjang tepat sebelum tanggal awal.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function rentangPembanding(): array
    {
        [$dari, $sampai] = $this->rentang();

        if ($this->sebulanPenuh()) {
            $awal = $dari->copy()->subMonthNoOverflow()->startOfMonth();

            return [$awal, $awal->copy()->endOfMonth()->startOfDay()];
        }

        $jumlahHari = (int) $dari->diffInDays($sampai) + 1;

        return [$dari->copy()->subDays($jumlahHari), $dari->copy()->subDay()];
    }

    /** Label periode yang sedang ditampilkan, mis. "Agustus 2026" atau "26 Jul – 25 Agu 2026". */
    public function labelPeriode(): string
    {
        return LaporanKehadiranService::labelPeriode(...$this->rentang());
    }

    /** Seluruh baris setelah pencarian nama dan pengurutan (belum dipotong per halaman). */
    #[Computed]
    public function barisTersaring(): array
    {
        $baris = collect($this->laporan['baris'] ?? []);

        if ($this->cari !== '') {
            $kata = mb_strtolower(trim($this->cari));
            $baris = $baris->filter(fn ($b) => str_contains(mb_strtolower($b['nama'].' '.$b['id'].' '.($b['departemen'] ?? '')), $kata));
        }

        $nilai = fn (array $b) => match ($this->urut) {
            'nama' => mb_strtolower($b['nama']),
            'departemen' => mb_strtolower($b['departemen'] ?? ''),
            'hadir' => $b['total']['hadir'] + $b['total']['wfh'] + 0.5 * $b['total']['setengah'],
            'persen' => $b['total']['persen'] ?? -1,
            default => $b['total'][$this->urut] ?? 0,
        };

        $baris = $this->arah === 'desc' ? $baris->sortByDesc($nilai) : $baris->sortBy($nilai);

        return $baris->values()->all();
    }

    #[Computed]
    public function perHalaman(): int
    {
        return max(5, (int) config('laporan_kehadiran.per_halaman', 25));
    }

    #[Computed]
    public function totalHalaman(): int
    {
        return max(1, (int) ceil(count($this->barisTersaring) / $this->perHalaman));
    }

    #[Computed]
    public function barisHalaman(): array
    {
        if ($this->semuaBaris) {
            return $this->barisTersaring;
        }

        $halaman = max(1, min($this->halaman, $this->totalHalaman));

        return array_slice($this->barisTersaring, ($halaman - 1) * $this->perHalaman, $this->perHalaman);
    }

    /** Baris karyawan yang rinciannya sedang dibuka. */
    #[Computed]
    public function rincianTerpilih(): ?array
    {
        if (! $this->terpilih) {
            return null;
        }

        return collect($this->laporan['baris'] ?? [])->firstWhere('id', $this->terpilih);
    }

    /** Data grafik harian (hanya bila lebih dari satu karyawan). */
    #[Computed]
    public function grafik(): array
    {
        $laporan = $this->laporan;

        if (! $laporan || count($laporan['baris']) < 2) {
            return [];
        }

        return array_map(fn ($h) => [
            'label' => $h['label'] ?? $h['hari'],
            'singkat' => $h['singkat'],
            'tanggal' => $h['tanggal'],
            'akhir_pekan' => $h['akhir_pekan'],
            'hadir' => $h['hadir'],
            'wfh' => $h['wfh'],
            'setengah' => $h['setengah'],
            'cuti' => $h['cuti'],
            'absen' => $h['absen'],
            'belum' => $h['belum'],
        ], $laporan['harian']);
    }

    /* ---------------------------------------------------------------------
     | Lingkup akses
     |-------------------------------------------------------------------- */

    protected function target(): ?string
    {
        $pengguna = auth()->user();

        return $pengguna->bolehLihatSemua() ? ($this->employee ?: null) : ($pengguna->employee_id ?: null);
    }

    protected function departemenAktif(): ?string
    {
        if ($this->employee !== '' || ! auth()->user()->bolehLihatSemua()) {
            return null;
        }

        return $this->department ?: null;
    }

    protected function sumberAktif(): ?string
    {
        return LaporanKehadiranService::normalkanSumber($this->sumber);
    }

    /** Parameter untuk tautan unduh Excel. */
    public function parameterUnduh(): array
    {
        [$dari, $sampai] = $this->rentang();

        return array_filter([
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
            'karyawan' => $this->target(),
            'departemen' => $this->departemenAktif(),
            'sumber' => $this->sumberAktif(),
        ]);
    }

    public function render()
    {
        return view('livewire.hr.attendance-report');
    }
}
