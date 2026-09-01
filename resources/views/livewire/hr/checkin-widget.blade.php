<div wire:init="muat"
     x-data="{
        lokasi: null,
        pesanLokasi: 'Mengambil lokasi…',
        ambilLokasi() {
            if (! navigator.geolocation) {
                this.pesanLokasi = 'Peramban tidak mendukung lokasi';
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.lokasi = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                    this.pesanLokasi = 'Lokasi terdeteksi (' + this.lokasi.lat.toFixed(5) + ', ' + this.lokasi.lng.toFixed(5) + ')';
                    $wire.setLokasi(this.lokasi.lat, this.lokasi.lng, this.pesanLokasi);
                },
                (err) => {
                    this.pesanLokasi = err.code === 1
                        ? 'Izin lokasi ditolak — absensi tetap dapat dicatat'
                        : 'Lokasi tidak dapat diambil — absensi tetap dapat dicatat';
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
            );
        }
     }"
     x-init="ambilLokasi()">

    @if ($galat)
        <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ $galat }}</div>
    @else
        <div class="space-y-4">
            {{-- Jam berjalan --}}
            <div class="text-center">
                <p class="text-3xl font-semibold tabular-nums text-dark"
                   x-data="{ jam: '' }"
                   x-init="jam = new Date().toLocaleTimeString('id-ID'); setInterval(() => jam = new Date().toLocaleTimeString('id-ID'), 1000)"
                   x-text="jam">—</p>
                <p class="mt-1 text-sm text-slate-500">{{ now()->translatedFormat('l, d F Y') }}</p>
            </div>

            {{-- Status hari ini --}}
            <div class="rounded-lg bg-slate-50 px-4 py-3 text-center text-sm">
                @if (! $siap)
                    <span class="text-slate-400">Memuat status absensi…</span>
                @elseif ($statusTerakhir === 'masuk')
                    <span class="text-emerald-700">Anda sudah absen masuk hari ini.</span>
                @elseif ($statusTerakhir === 'pulang')
                    <span class="text-slate-600">Anda sudah absen pulang hari ini.</span>
                @else
                    <span class="text-slate-500">Belum ada absensi hari ini.</span>
                @endif
            </div>

            {{-- Tombol --}}
            <div class="grid gap-3 sm:grid-cols-2">
                <button type="button" wire:click="catat('IN')" wire:loading.attr="disabled"
                        @disabled(! $siap || $statusTerakhir === 'masuk')
                        class="btn-primary flex-col gap-1 py-6 text-base disabled:cursor-not-allowed">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h12M15 4h4v16h-4"/>
                    </svg>
                    Absen Masuk
                </button>

                <button type="button" wire:click="catat('OUT')" wire:loading.attr="disabled"
                        @disabled(! $siap || $statusTerakhir !== 'masuk')
                        class="btn-outline flex-col gap-1 py-6 text-base disabled:cursor-not-allowed">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16l4-4m0 0l-4-4m4 4H5M9 4H5v16h4"/>
                    </svg>
                    Absen Pulang
                </button>
            </div>

            {{-- Lokasi --}}
            <p class="flex items-center justify-center gap-1.5 text-xs text-slate-400">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-6.3 7-11a7 7 0 10-14 0c0 4.7 7 11 7 11z"/>
                    <circle cx="12" cy="10" r="2.5"/>
                </svg>
                <span x-text="pesanLokasi">Mengambil lokasi…</span>
            </p>

            <div wire:loading wire:target="catat" class="text-center text-xs text-primary">Menyimpan absensi…</div>
        </div>

        {{-- Riwayat --}}
        @if (! $ringkas && $siap)
            <div class="mt-6 border-t border-slate-200 pt-5">
                <h3 class="mb-3 text-sm font-semibold text-dark">Riwayat Minggu Ini</h3>

                @forelse ($this->riwayatMingguan as $tanggal => $catatan)
                    <div class="mb-4">
                        <p class="mb-2 text-xs font-medium uppercase tracking-wide text-slate-400">
                            {{ \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}
                        </p>
                        <div class="space-y-1.5">
                            @foreach (collect($catatan)->sortBy('time') as $baris)
                                <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm">
                                    <span class="flex items-center gap-2">
                                        <x-badge :color="strtoupper($baris['log_type']) === 'IN' ? 'success' : 'slate'">
                                            {{ strtoupper($baris['log_type']) === 'IN' ? 'Masuk' : 'Pulang' }}
                                        </x-badge>
                                        <span class="tabular-nums text-dark">
                                            {{ \Illuminate\Support\Carbon::parse($baris['time'])->format('H:i:s') }}
                                        </span>
                                    </span>
                                    @if (! empty($baris['device_id']))
                                        <span class="truncate text-xs text-slate-400">{{ $baris['device_id'] }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg bg-slate-50 px-4 py-6 text-center text-sm text-slate-400">
                        Belum ada absensi tercatat minggu ini.
                    </p>
                @endforelse
            </div>
        @endif
    @endif
</div>
