@php
    use App\Services\Erp\AttendanceService;
    $namaBulan = \Illuminate\Support\Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y');
@endphp

<div wire:init="muat">

    {{-- Pengatur tampilan --}}
    <div class="card card-body mb-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex items-end gap-2">
                <div>
                    <label class="form-label" for="bulan">Bulan</label>
                    <select id="bulan" wire:model.live="bulan" class="form-select w-40">
                        @foreach (range(1, 12) as $b)
                            <option value="{{ $b }}">{{ \Illuminate\Support\Carbon::create(2000, $b, 1)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label" for="tahun">Tahun</label>
                    <select id="tahun" wire:model.live="tahun" class="form-select w-28">
                        @foreach (range(now()->year - 5, now()->year + 1) as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="button" wire:click="bulanIni" class="btn-outline">Bulan ini</button>
            </div>

            @if (auth()->user()->bolehLihatSemua())
                <div class="w-full sm:w-80">
                    <label class="form-label" for="karyawan">Karyawan</label>
                    <select id="karyawan" wire:model.live="employee" class="form-select">
                        <option value="">Semua karyawan</option>
                        @foreach ($daftarKaryawan as $k)
                            <option value="{{ $k['name'] }}">{{ $k['employee_name'] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>

    @if ($galat)
        <div class="card card-body text-sm text-red-700">{{ $galat }}</div>
    @else
        <div class="grid gap-4 lg:grid-cols-3">
            {{-- Kalender --}}
            <div class="lg:col-span-2">
                <x-card>
                    <x-slot:actions>
                        <button type="button" wire:click="bulanSebelumnya" class="btn-outline px-2 py-1" aria-label="Bulan sebelumnya">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M15 18l-6-6 6-6"/>
                            </svg>
                        </button>
                        <button type="button" wire:click="bulanBerikutnya" class="btn-outline px-2 py-1" aria-label="Bulan berikutnya">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M9 6l6 6-6 6"/>
                            </svg>
                        </button>
                    </x-slot:actions>

                    <p class="mb-4 text-center text-base font-semibold text-dark">{{ $namaBulan }}</p>

                    <div class="grid grid-cols-7 gap-1 text-center text-xs font-medium uppercase text-slate-400">
                        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h)
                            <div class="py-1">{{ $h }}</div>
                        @endforeach
                    </div>

                    <div class="mt-1 grid grid-cols-7 gap-1">
                        @foreach ($this->kotakKalender as $sel)
                            @if ($sel === null)
                                <div></div>
                            @else
                                <button type="button" wire:click="pilihTanggal('{{ $sel['tanggal'] }}')"
                                        @class([
                                            'flex aspect-square flex-col items-center justify-center rounded-lg text-sm ring-1 transition',
                                            AttendanceService::kelas($sel['status']),
                                            'ring-2 ring-primary' => $tanggalDipilih === $sel['tanggal'],
                                            'font-bold' => $sel['hari_ini'],
                                            'opacity-60' => $sel['akhir_pekan'] && ! $sel['status'],
                                        ])
                                        title="{{ $sel['libur'] ?: AttendanceService::label($sel['status']) }}">
                                    <span>{{ $sel['hari'] }}</span>
                                    @if ($sel['jumlah'] > 1)
                                        <span class="text-[10px] opacity-80">{{ $sel['jumlah'] }} orang</span>
                                    @endif
                                </button>
                            @endif
                        @endforeach
                    </div>

                    {{-- Keterangan warna --}}
                    <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4 text-xs">
                        @foreach (AttendanceService::WARNA as $status => $info)
                            <span class="rounded-full px-2.5 py-1 ring-1 {{ $info['kelas'] }}">{{ $info['label'] }}</span>
                        @endforeach
                    </div>
                </x-card>
            </div>

            {{-- Panel samping --}}
            <div class="space-y-4">
                <x-card title="Rekap {{ $namaBulan }}">
                    @if (! $siap)
                        <p class="text-sm text-slate-400">Memuat…</p>
                    @elseif (empty($this->rekap))
                        <p class="text-sm text-slate-400">Belum ada data kehadiran pada bulan ini.</p>
                    @else
                        <dl class="space-y-2">
                            @foreach ($this->rekap as $status => $jumlah)
                                <div class="flex items-center justify-between text-sm">
                                    <dt class="text-slate-600">{{ AttendanceService::label($status) }}</dt>
                                    <dd class="font-semibold text-dark">{{ $jumlah }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </x-card>

                <x-card title="Rincian Tanggal"
                        subtitle="{{ $tanggalDipilih ? \Illuminate\Support\Carbon::parse($tanggalDipilih)->translatedFormat('l, d F Y') : 'Klik salah satu tanggal' }}">
                    @if (! $tanggalDipilih)
                        <p class="text-sm text-slate-400">Pilih tanggal pada kalender untuk melihat rinciannya.</p>
                    @elseif (empty($this->rincianTerpilih))
                        <p class="text-sm text-slate-400">
                            {{ $hariLibur[$tanggalDipilih]['keterangan'] ?? 'Tidak ada catatan kehadiran pada tanggal ini.' }}
                        </p>
                    @else
                        <div class="space-y-3">
                            @foreach ($this->rincianTerpilih as $catatan)
                                <div class="rounded-lg bg-slate-50 p-3 text-sm">
                                    <div class="flex items-center justify-between">
                                        <span class="font-medium text-dark">{{ $catatan['employee_name'] ?? $catatan['employee'] }}</span>
                                        <span class="rounded-full px-2 py-0.5 text-xs ring-1 {{ AttendanceService::kelas($catatan['status'] ?? null) }}">
                                            {{ AttendanceService::label($catatan['status'] ?? null) }}
                                        </span>
                                    </div>
                                    <dl class="mt-2 grid grid-cols-2 gap-1 text-xs text-slate-500">
                                        <div>Jam masuk: <span class="text-dark">{{ $catatan['in_time'] ? \Illuminate\Support\Carbon::parse($catatan['in_time'])->format('H:i') : '—' }}</span></div>
                                        <div>Jam pulang: <span class="text-dark">{{ $catatan['out_time'] ? \Illuminate\Support\Carbon::parse($catatan['out_time'])->format('H:i') : '—' }}</span></div>
                                        <div>Jam kerja: <span class="text-dark">{{ $catatan['working_hours'] ? number_format((float) $catatan['working_hours'], 1, ',', '.').' jam' : '—' }}</span></div>
                                        <div>
                                            @if (! empty($catatan['late_entry']))
                                                <span class="text-warning">Terlambat</span>
                                            @elseif (! empty($catatan['early_exit']))
                                                <span class="text-warning">Pulang awal</span>
                                            @else
                                                <span class="text-slate-400">Tepat waktu</span>
                                            @endif
                                        </div>
                                    </dl>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    @endif
</div>
