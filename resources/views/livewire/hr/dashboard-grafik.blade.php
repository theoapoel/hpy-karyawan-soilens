<div wire:init="muat">
    <x-card title="Kehadiran 7 Hari Terakhir"
            subtitle="{{ auth()->user()->bolehLihatSemua() ? 'Seluruh karyawan' : 'Kehadiran Anda' }}">
        @if ($galat)
            <div class="flex h-64 items-center justify-center text-sm text-danger" role="alert">{{ $galat }}</div>
        @elseif (! $siap)
            <div class="flex h-64 items-center justify-center text-sm"><x-spinner label="Memuat data…" /></div>
        @elseif (! $this->adaData)
            <div class="flex h-64 flex-col items-center justify-center gap-1 text-center">
                <p class="text-sm text-dim">Belum ada data kehadiran pada 7 hari terakhir.</p>
                <p class="text-xs text-dim">Data muncul setelah kehadiran dicatat di ERP HPY.</p>
            </div>
        @else
            {{-- wire:key memaksa Livewire menyisipkan elemen baru utuh (bukan menambal elemen "Memuat"),
                 sehingga canvas sudah ada saat Alpine memanggil gambar(). --}}
            <div class="h-64" wire:ignore wire:key="grafik-{{ md5(json_encode($grafik)) }}"
                 x-data="grafikKehadiran(@js($grafik))" x-init="$nextTick(() => gambar())">
                <canvas x-ref="kanvas" role="img" aria-label="Grafik batang bertumpuk kehadiran 7 hari terakhir: hadir, setengah hari, cuti, dan tidak hadir per hari"></canvas>
            </div>
        @endif
    </x-card>
</div>

@once
    @push('scripts')
        <script>
            // Warna dataset dibaca dari token CSS (window.hpyChartColors) supaya mengikuti tema.
            function grafikKehadiran(data) {
                return {
                    chart: null,
                    warnaSeri() {
                        const c = window.hpyChartColors();
                        return [c.success, c.warning, c.primary, c.danger];
                    },
                    gambar() {
                        if (typeof Chart === 'undefined' || ! this.$refs.kanvas) return;
                        const seri = this.warnaSeri();
                        const c = window.hpyChartColors();
                        const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                        this.chart = new Chart(this.$refs.kanvas, {
                            type: 'bar',
                            data: {
                                labels: data.map(d => d.label),
                                datasets: [
                                    { label: 'Hadir', data: data.map(d => d.hadir), backgroundColor: seri[0], borderRadius: 4 },
                                    { label: 'Setengah Hari', data: data.map(d => d.setengah_hari), backgroundColor: seri[1], borderRadius: 4 },
                                    { label: 'Cuti', data: data.map(d => d.cuti), backgroundColor: seri[2], borderRadius: 4 },
                                    { label: 'Tidak Hadir', data: data.map(d => d.absen), backgroundColor: seri[3], borderRadius: 4 },
                                ],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                animation: kurangiGerak ? false : { duration: 400, easing: 'easeOutQuart' },
                                scales: {
                                    x: { stacked: true, grid: { display: false } },
                                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: c.line } },
                                },
                                plugins: {
                                    legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } },
                                },
                            },
                        });

                        window.addEventListener('theme-changed', () => this.segarkan());
                    },
                    segarkan() {
                        if (! this.chart) return;
                        const seri = this.warnaSeri();
                        const c = window.hpyChartColors();
                        this.chart.data.datasets.forEach((d, i) => { d.backgroundColor = seri[i]; });
                        this.chart.options.scales.y.grid.color = c.line;
                        this.chart.options.color = c.dim;
                        this.chart.update();
                    },
                };
            }
        </script>
    @endpush
@endonce
