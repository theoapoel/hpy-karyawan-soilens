<div wire:init="muat">
    <x-card title="Ringkasan Kehadiran Bulan Ini"
            subtitle="{{ auth()->user()->bolehLihatSemua() ? 'Seluruh karyawan' : 'Kehadiran Anda' }} &middot; {{ $ringkasan['periode'] ?? now()->translatedFormat('F Y') }}">
        @if ($galat)
            <div class="flex h-56 items-center justify-center text-sm text-danger" role="alert">{{ $galat }}</div>
        @elseif (! $siap)
            <div class="flex h-56 items-center justify-center text-sm"><x-spinner label="Memuat data…" /></div>
        @elseif (! $this->adaData)
            <div class="flex h-56 flex-col items-center justify-center gap-1 text-center">
                <p class="text-sm text-dim">Belum ada data kehadiran bulan ini.</p>
                <p class="text-xs text-dim">Data muncul setelah kehadiran dicatat di ERP HPY.</p>
            </div>
        @else
            {{-- wire:key memaksa Livewire menyisipkan elemen baru utuh (bukan menambal elemen "Memuat"),
                 sehingga canvas sudah ada saat Alpine memanggil gambar(). --}}
            <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-center sm:justify-center"
                 wire:ignore wire:key="donut-{{ md5(json_encode($ringkasan)) }}"
                 x-data="donutKehadiran(@js($ringkasan))" x-init="$nextTick(() => gambar())">
                <div class="h-56 w-56 shrink-0">
                    <canvas x-ref="kanvas" role="img"
                            aria-label="Donut ringkasan kehadiran bulan ini: hadir, setengah hari, cuti, dan tidak hadir"></canvas>
                </div>

                <dl class="grid w-full grid-cols-2 gap-3 sm:w-auto">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-success"></span>
                        <dt class="text-xs text-dim">Hadir</dt>
                        <dd class="num ml-auto text-sm font-semibold text-bright">{{ $ringkasan['hadir'] }}</dd>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-warning"></span>
                        <dt class="text-xs text-dim">Setengah Hari</dt>
                        <dd class="num ml-auto text-sm font-semibold text-bright">{{ $ringkasan['setengah_hari'] }}</dd>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-primary"></span>
                        <dt class="text-xs text-dim">Cuti</dt>
                        <dd class="num ml-auto text-sm font-semibold text-bright">{{ $ringkasan['cuti'] }}</dd>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-danger"></span>
                        <dt class="text-xs text-dim">Tidak Hadir</dt>
                        <dd class="num ml-auto text-sm font-semibold text-bright">{{ $ringkasan['absen'] }}</dd>
                    </div>
                </dl>
            </div>
        @endif
    </x-card>
</div>

@once
    @push('scripts')
        <script>
            // Warna dataset dibaca dari token CSS (window.hpyChartColors) supaya mengikuti tema.
            function donutKehadiran(data) {
                return {
                    chart: null,
                    warnaSeri() {
                        const c = window.hpyChartColors();
                        return [c.success, c.warning, c.primary, c.danger];
                    },
                    gambar() {
                        if (typeof Chart === 'undefined' || ! this.$refs.kanvas) return;
                        const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                        this.chart = new Chart(this.$refs.kanvas, {
                            type: 'doughnut',
                            data: {
                                labels: ['Hadir', 'Setengah Hari', 'Cuti', 'Tidak Hadir'],
                                datasets: [{
                                    data: [data.hadir, data.setengah_hari, data.cuti, data.absen],
                                    backgroundColor: this.warnaSeri(),
                                    borderWidth: 0,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '70%',
                                animation: kurangiGerak ? false : { duration: 400, easing: 'easeOutQuart' },
                                plugins: { legend: { display: false } },
                            },
                        });

                        window.addEventListener('theme-changed', () => this.segarkan());
                    },
                    segarkan() {
                        if (! this.chart) return;
                        this.chart.data.datasets[0].backgroundColor = this.warnaSeri();
                        this.chart.update();
                    },
                };
            }
        </script>
    @endpush
@endonce
