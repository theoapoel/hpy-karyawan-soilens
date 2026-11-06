<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Carbon;

/**
 * Penyaring rentang tanggal (Dari – Sampai) untuk halaman kehadiran.
 *
 * Rentang adalah sumber kebenaran; pilihan bulan/tahun hanya jalan pintas yang
 * menyetel rentang menjadi sebulan penuh. Komponen pemakai harus punya properti
 * publik `int $bulan`, `int $tahun`, `string $dari`, dan `string $sampai`.
 */
trait MemakaiRentangTanggal
{
    /** Pemberitahuan bila rentang yang diminta dipotong ke batas maksimal. */
    public ?string $catatanRentang = null;

    public static function maksHariRentang(): int
    {
        return max(1, (int) config('laporan_kehadiran.rentang_maks_hari', 92));
    }

    /** Dipanggil dari mount(): pakai rentang dari URL bila sah, selain itu sebulan penuh. */
    protected function siapkanRentang(): void
    {
        $this->bulan ??= (int) now()->month;
        $this->tahun ??= (int) now()->year;
        $this->bulan = max(1, min(12, $this->bulan));
        $this->tahun = max(2000, min(2100, $this->tahun));

        if (! $this->rapikanRentang()) {
            $this->setelBulanPenuh();
        }
    }

    /** Setel rentang menjadi sebulan penuh menurut $bulan dan $tahun. */
    protected function setelBulanPenuh(): void
    {
        $this->bulan = max(1, min(12, $this->bulan));
        $this->tahun = max(2000, min(2100, $this->tahun));

        $awal = Carbon::create($this->tahun, $this->bulan, 1);

        $this->dari = $awal->toDateString();
        $this->sampai = $awal->copy()->endOfMonth()->toDateString();
        $this->catatanRentang = null;
    }

    /**
     * Rapikan rentang setelah diubah: tukar bila terbalik, potong ke batas
     * maksimal, dan samakan pilihan bulan/tahun dengan tanggal awal.
     * Mengembalikan false bila salah satu tanggal belum sah (mis. masih diketik).
     */
    protected function rapikanRentang(): bool
    {
        $this->catatanRentang = null;

        if (! $this->tanggalValid($this->dari) || ! $this->tanggalValid($this->sampai)) {
            return false;
        }

        if ($this->dari > $this->sampai) {
            [$this->dari, $this->sampai] = [$this->sampai, $this->dari];
        }

        $maks = static::maksHariRentang();
        $awal = Carbon::parse($this->dari)->startOfDay();

        if ($awal->diffInDays(Carbon::parse($this->sampai)->startOfDay()) >= $maks) {
            $this->sampai = $awal->copy()->addDays($maks - 1)->toDateString();
            $this->catatanRentang = "Rentang dibatasi paling lama {$maks} hari; tanggal akhir disesuaikan.";
        }

        $this->bulan = (int) $awal->month;
        $this->tahun = (int) $awal->year;

        return true;
    }

    /**
     * Rentang yang berlaku. Bila isian tanggal belum sah, jatuh kembali ke
     * sebulan penuh menurut $bulan dan $tahun.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function rentang(): array
    {
        if ($this->tanggalValid($this->dari) && $this->tanggalValid($this->sampai) && $this->dari <= $this->sampai) {
            return [Carbon::parse($this->dari)->startOfDay(), Carbon::parse($this->sampai)->startOfDay()];
        }

        $awal = Carbon::create($this->tahun, $this->bulan, 1)->startOfDay();

        return [$awal, $awal->copy()->endOfMonth()->startOfDay()];
    }

    /** Apakah rentang yang berlaku tepat satu bulan kalender penuh. */
    public function sebulanPenuh(): bool
    {
        [$dari, $sampai] = $this->rentang();

        return $dari->day === 1 && $sampai->isSameDay($dari->copy()->endOfMonth());
    }

    /** Kembalikan rentang ke sebulan penuh (bulan dari tanggal awal). */
    public function bulanPenuh(): void
    {
        $this->updated('bulan');
    }

    protected function tanggalValid(?string $t): bool
    {
        if (! $t || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $t, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && (int) $m[1] >= 2000 && (int) $m[1] <= 2100;
    }
}
