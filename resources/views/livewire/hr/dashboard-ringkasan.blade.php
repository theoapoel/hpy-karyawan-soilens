<div wire:init="muat">
    @if ($galat)
        <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">
            {{ $galat }}
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Karyawan Aktif" color="primary"
                     :value="$siap ? number_format($karyawanAktif, 0, ',', '.') : '…'"
                     caption="Seluruh perusahaan"
                     icon="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87M12 12a4 4 0 100-8 4 4 0 000 8z" />

        <x-stat-card label="Hadir Hari Ini" color="success"
                     :value="$siap ? number_format($hadirHariIni, 0, ',', '.') : '…'"
                     caption="Berdasarkan absensi masuk"
                     icon="M5 13l4 4L19 7" />

        <x-stat-card label="Cuti Hari Ini" color="secondary"
                     :value="$siap ? number_format($cutiHariIni, 0, ',', '.') : '…'"
                     caption="Pengajuan disetujui"
                     icon="M8 3v4M16 3v4M3 9h18M4 5h16v16H4z" />

        <x-stat-card label="Terlambat Hari Ini" color="warning"
                     :value="$siap ? number_format($terlambatHariIni, 0, ',', '.') : '…'"
                     caption="Absen masuk setelah 08.00"
                     icon="M12 8v4l3 2M12 21a9 9 0 110-18 9 9 0 010 18z" />
    </div>

    @if ($menungguPersetujuan > 0)
        <a href="{{ route('leave.index', ['lingkup' => 'semua', 'status' => 'Open']) }}"
           class="mt-4 flex items-center justify-between rounded-lg bg-warning/10 px-4 py-3 text-sm ring-1 ring-warning/30 hover:bg-warning/15">
            <span class="text-amber-800">
                <strong>{{ $menungguPersetujuan }}</strong> pengajuan cuti menunggu persetujuan Anda.
            </span>
            <span class="font-medium text-amber-800">Tinjau &rarr;</span>
        </a>
    @endif
</div>
