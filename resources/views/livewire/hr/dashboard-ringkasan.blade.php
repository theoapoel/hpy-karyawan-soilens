<div wire:init="muat">
    @if ($galat)
        <div class="mb-4 notice notice-red">
            {{ $galat }}
        </div>
    @endif

    <div class="m-stagger grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Karyawan Aktif" color="neutral"
                     :value="$siap ? number_format($karyawanAktif, 0, ',', '.') : '…'"
                     caption="Seluruh perusahaan"
                     icon="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87M12 12a4 4 0 100-8 4 4 0 000 8z" />

        <x-stat-card label="Hadir Hari Ini" color="success"
                     :value="$siap ? number_format($hadirHariIni, 0, ',', '.') : '…'"
                     caption="Berdasarkan absensi masuk"
                     :trend="$siap ? $trenHadir : null"
                     icon="M5 13l4 4L19 7" />

        <x-stat-card label="Cuti Hari Ini" color="secondary"
                     :value="$siap ? number_format($cutiHariIni, 0, ',', '.') : '…'"
                     caption="Pengajuan disetujui"
                     :trend="$siap ? $trenCuti : null"
                     trend-invert
                     icon="M8 3v4M16 3v4M3 9h18M4 5h16v16H4z" />

        <x-stat-card label="Terlambat Hari Ini" color="warning"
                     :value="$siap ? number_format($terlambatHariIni, 0, ',', '.') : '…'"
                     caption="Absen masuk setelah 08.00"
                     :trend="$siap ? $trenTerlambat : null"
                     trend-invert
                     icon="M12 8v4l3 2M12 21a9 9 0 110-18 9 9 0 010 18z" />
    </div>

    @if ($menungguPersetujuan > 0)
        <a href="{{ route('leave.index', ['lingkup' => 'semua', 'status' => 'Open']) }}"
           class="notice notice-amber mt-4 flex items-center justify-between gap-3 transition-shadow hover:ring-warning/60">
            <span class="text-warning-ink">
                <strong>{{ $menungguPersetujuan }}</strong> pengajuan cuti menunggu persetujuan Anda.
            </span>
            <span class="font-medium text-warning-ink">Tinjau &rarr;</span>
        </a>
    @endif
</div>
