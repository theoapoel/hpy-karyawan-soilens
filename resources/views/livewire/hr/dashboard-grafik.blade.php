<div wire:init="muat">
    <x-card title="Kehadiran 7 Hari Terakhir"
            subtitle="{{ auth()->user()->bolehLihatSemua() ? 'Seluruh karyawan' : 'Kehadiran Anda' }}">
        @if ($galat)
            <div class="flex h-64 items-center justify-center text-sm text-red-700">{{ $galat }}</div>
        @elseif (! $siap)
            <div class="flex h-64 items-center justify-center text-sm text-slate-400">Memuat data…</div>
        @elseif (! $this->adaData)
            <div class="flex h-64 flex-col items-center justify-center gap-1 text-center">
                <p class="text-sm text-slate-500">Belum ada data kehadiran pada 7 hari terakhir.</p>
                <p class="text-xs text-slate-400">Data muncul setelah kehadiran dicatat di ERP HPY.</p>
            </div>
        @else
            <div class="h-64" wire:ignore x-data="grafikKehadiran(@js($grafik))" x-init="gambar()">
                <canvas x-ref="kanvas"></canvas>
            </div>
        @endif
    </x-card>
</div>

@once
    @push('scripts')
        <script>
            function grafikKehadiran(data) {
                return {
                    gambar() {
                        new Chart(this.$refs.kanvas, {
                            type: 'bar',
                            data: {
                                labels: data.map(d => d.label),
                                datasets: [
                                    { label: 'Hadir', data: data.map(d => d.hadir), backgroundColor: '#10B981', borderRadius: 4 },
                                    { label: 'Setengah Hari', data: data.map(d => d.setengah_hari), backgroundColor: '#F59E0B', borderRadius: 4 },
                                    { label: 'Cuti', data: data.map(d => d.cuti), backgroundColor: '#0EA5E9', borderRadius: 4 },
                                    { label: 'Tidak Hadir', data: data.map(d => d.absen), backgroundColor: '#EF4444', borderRadius: 4 },
                                ],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    x: { stacked: true, grid: { display: false } },
                                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } },
                                },
                                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } },
                            },
                        });
                    },
                };
            }
        </script>
    @endpush
@endonce
