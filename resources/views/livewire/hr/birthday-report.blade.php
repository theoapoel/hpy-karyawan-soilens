@php
    use Illuminate\Support\Carbon;

    $pengguna = auth()->user();
    $hr = $pengguna->bolehLihatSemua();
    $laporan = $this->laporan;
    $galat = $this->galat;
    $rekap = $laporan['rekap'] ?? null;
    $namaBulan = Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y');
    $ikhtisar = $tampilan === 'tahun' ? $this->ikhtisar : [];
    $angka = fn ($n, $d = 0) => number_format((float) $n, $d, ',', '.');

    $labelJarak = function (int $jarak): array {
        return match (true) {
            $jarak === 0 => ['Hari ini 🎂', 'pill-green'],
            $jarak === 1 => ['Besok', 'pill-primary'],
            $jarak > 1 && $jarak <= 7 => [$jarak.' hari lagi', 'pill-primary'],
            $jarak > 7 => [$jarak.' hari lagi', 'pill-gray'],
            $jarak === -1 => ['Kemarin', 'pill-gray'],
            default => [abs($jarak).' hari lalu', 'pill-gray'],
        };
    };
@endphp

<div wire:init="muat" id="laporan-ulang-tahun" class="space-y-4"
     @cetak-siap.window="setTimeout(() => window.print(), 350)">

    <div class="cetak-tampil hidden">
        <h1 class="text-lg font-semibold text-bright">Ulang Tahun Karyawan {{ $tampilan === 'tahun' ? $tahun : $namaBulan }}</h1>
        <p class="text-xs text-dim">{{ $pengguna->company ?: config('app.name') }}@if ($department) &middot; Departemen {{ $department }}@endif &middot; Dicetak {{ now()->translatedFormat('d F Y H:i') }}</p>
    </div>

    {{-- Penyaring --}}
    <div class="card card-body cetak-sembunyi">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex items-end gap-1.5">
                <button type="button" wire:click="bulanSebelumnya" class="icon-btn border border-edge" aria-label="Bulan sebelumnya">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 18l-6-6 6-6"/></svg>
                </button>
                <div>
                    <label class="form-label" for="ut-bulan">Bulan</label>
                    <select id="ut-bulan" wire:model.live="bulan" class="form-select w-36" @disabled($tampilan === 'tahun')>
                        @foreach (range(1, 12) as $b)
                            <option value="{{ $b }}">{{ Carbon::create(2000, $b, 1)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="ut-tahun">Tahun</label>
                    <select id="ut-tahun" wire:model.live="tahun" class="form-select w-24">
                        @foreach (range(now()->year - 1, now()->year + 2) as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" wire:click="bulanBerikutnya" class="icon-btn border border-edge" aria-label="Bulan berikutnya">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 6l6 6-6 6"/></svg>
                </button>
                <button type="button" wire:click="bulanIni" class="btn-ghost">Bulan ini</button>
            </div>

            <div class="w-full sm:w-48">
                <label class="form-label" for="ut-departemen">Departemen</label>
                <select id="ut-departemen" wire:model.live="department" class="form-select">
                    <option value="">Semua departemen</option>
                    @foreach ($this->daftarDepartemen as $d)
                        <option value="{{ $d }}">{{ $d }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full sm:w-52">
                <label class="form-label" for="ut-cari">Cari</label>
                <input id="ut-cari" type="search" wire:model.live.debounce.400ms="cari" class="form-input" placeholder="Nama, ID, jabatan…">
            </div>

            <div class="ml-auto flex flex-wrap items-end gap-2">
                <div class="inline-flex rounded-lg border border-edge bg-surface-2 p-0.5" role="tablist" aria-label="Tampilan">
                    <button type="button" role="tab" wire:click="ubahTampilan('bulan')" aria-selected="{{ $tampilan === 'bulan' ? 'true' : 'false' }}"
                            class="rounded-md px-3 py-1.5 text-xs font-medium transition {{ $tampilan === 'bulan' ? 'bg-surface text-bright shadow-sm' : 'text-dim hover:text-bright' }}">Bulan</button>
                    <button type="button" role="tab" wire:click="ubahTampilan('tahun')" aria-selected="{{ $tampilan === 'tahun' ? 'true' : 'false' }}"
                            class="rounded-md px-3 py-1.5 text-xs font-medium transition {{ $tampilan === 'tahun' ? 'bg-surface text-bright shadow-sm' : 'text-dim hover:text-bright' }}">Setahun</button>
                </div>
                <button type="button" wire:click="segarkan" class="icon-btn border border-edge" title="Baca ulang dari ERP HPY" aria-label="Segarkan data">
                    <svg class="h-4 w-4" wire:loading.class="animate-spin" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 12a9 9 0 11-2.64-6.36M21 3v6h-6"/></svg>
                </button>
                @if ($laporan && $hr)
                    <a href="{{ route('laporan-ulang-tahun.excel', $this->parameterUnduh()) }}" class="btn-ghost" title="Unduh daftar ulang tahun setahun (Excel)">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v3h16v-3"/></svg>
                        Excel
                    </a>
                @endif
                @if ($laporan)
                    <button type="button" wire:click="cetak" class="btn-ghost" title="Cetak atau simpan sebagai PDF">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v7H6z"/></svg>
                        Cetak
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if ($galat)
        <div class="notice notice-red" role="alert">{{ $galat }}</div>
    @elseif (! $siap || ! $laporan)
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-hidden="true">
            @for ($i = 0; $i < 4; $i++)<div class="card card-body h-24 animate-pulse"></div>@endfor
        </div>
        <div class="card card-body flex h-48 items-center justify-center text-sm text-dim">Menyusun daftar ulang tahun…</div>
    @else
        <div class="space-y-4 transition-opacity" wire:loading.class="opacity-60">

            {{-- Ubin angka --}}
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="card card-body card-glow">
                    <p class="text-xs font-medium uppercase tracking-wide text-dim">Ulang tahun {{ Carbon::create($tahun, $bulan, 1)->translatedFormat('F') }}</p>
                    <p class="mt-1 text-4xl font-semibold text-bright">{{ $angka($rekap['bulan_ini']) }}</p>
                    <p class="mt-1 text-xs text-dim">dari {{ $angka($rekap['karyawan']) }} karyawan aktif{{ $department ? ' di '.$department : '' }}</p>
                </div>
                <div class="card card-body">
                    <p class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-dim"><span class="h-2 w-2 rounded-full bg-success"></span>Hari ini</p>
                    <p class="mt-1 text-2xl font-semibold text-bright">{{ $angka($rekap['hari_ini']) }}</p>
                    <p class="mt-0.5 text-xs text-dim">{{ now()->translatedFormat('l, d F') }}</p>
                </div>
                <div class="card card-body">
                    <p class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-dim"><span class="h-2 w-2 rounded-full bg-primary"></span>7 hari ke depan</p>
                    <p class="mt-1 text-2xl font-semibold text-bright">{{ $angka($rekap['tujuh_hari']) }}</p>
                    <p class="mt-0.5 text-xs text-dim">termasuk hari ini, pada bulan ini</p>
                </div>
                <div class="card card-body">
                    @if ($hr)
                        <p class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-dim"><span class="h-2 w-2 rounded-full bg-warning"></span>Rata-rata usia</p>
                        <p class="mt-1 text-2xl font-semibold text-bright">{{ $rekap['rata_usia'] === null ? '–' : $angka($rekap['rata_usia'], 1).' th' }}</p>
                        <p class="mt-0.5 text-xs text-dim">{{ $rekap['tanpa_tanggal'] ? $angka($rekap['tanpa_tanggal']).' karyawan tanpa tanggal lahir' : 'seluruh karyawan aktif' }}</p>
                    @else
                        <p class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-dim"><span class="h-2 w-2 rounded-full bg-warning"></span>Sudah lewat</p>
                        <p class="mt-1 text-2xl font-semibold text-bright">{{ $angka($rekap['sudah_lewat']) }}</p>
                        <p class="mt-0.5 text-xs text-dim">pada bulan ini</p>
                    @endif
                </div>
            </div>

            @if ($hr && $rekap['tanpa_tanggal'] > 0 && $tampilan === 'bulan')
                <details class="notice notice-amber">
                    <summary class="cursor-pointer"><strong>{{ $angka($rekap['tanpa_tanggal']) }}</strong> karyawan aktif belum memiliki tanggal lahir di ERP HPY, sehingga tidak muncul di laporan ini.</summary>
                    <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs">
                        @foreach ($laporan['tanpa_tanggal'] as $t)
                            <li>
                                @if (Route::has('employees.show'))
                                    <a href="{{ route('employees.show', $t['id']) }}" class="link">{{ $t['nama'] }}</a>
                                @else
                                    {{ $t['nama'] }}
                                @endif
                                <span class="text-dim">({{ $t['id'] }})</span>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            @if ($tampilan === 'tahun')
                {{-- Ikhtisar setahun --}}
                @php $maks = max(1, collect($ikhtisar)->max('jumlah')); @endphp
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($ikhtisar as $bl)
                        <button type="button" wire:click="pilihBulan({{ $bl['bulan'] }})"
                                class="card card-body text-left transition hover:border-primary {{ $bl['bulan_ini'] ? 'ring-2 ring-primary/40' : '' }}">
                            <div class="flex items-start justify-between">
                                <div>
                                    <p class="text-sm font-semibold text-bright">{{ $bl['nama_bulan'] }}</p>
                                    <p class="text-xs text-dim">{{ $bl['jumlah'] }} orang</p>
                                </div>
                                <span class="text-2xl font-semibold text-bright">{{ $bl['jumlah'] }}</span>
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-hover" aria-hidden="true">
                                <div class="h-full rounded-full bg-primary" style="width: {{ round($bl['jumlah'] / $maks * 100) }}%"></div>
                            </div>
                            <ul class="mt-3 space-y-1 text-xs text-body">
                                @foreach (array_slice($bl['baris'], 0, 4) as $b)
                                    <li class="flex justify-between gap-2">
                                        <span class="truncate">{{ $b['nama'] }}</span>
                                        <span class="num shrink-0 text-dim">{{ str_pad($b['hari'], 2, '0', STR_PAD_LEFT) }}</span>
                                    </li>
                                @endforeach
                                @if (count($bl['baris']) > 4)
                                    <li class="text-dim">+{{ count($bl['baris']) - 4 }} lainnya</li>
                                @endif
                            </ul>
                        </button>
                    @endforeach
                </div>
            @else
                {{-- Daftar per tanggal --}}
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-edge px-5 py-3">
                        <p class="text-sm text-dim"><strong class="text-bright">{{ $angka(count($laporan['baris'])) }}</strong> karyawan berulang tahun pada {{ $namaBulan }}</p>
                        <div class="flex items-center gap-3 text-xs text-dim"><span wire:loading><x-spinner size="sm" label="Memuat…" /></span><span class="hidden sm:inline">Data ERP HPY per {{ $laporan['dibuat'] }}</span></div>
                    </div>

                    @if (! $laporan['baris'])
                        <div class="px-5 py-12 text-center text-sm text-dim">
                            {{ $cari !== '' ? 'Tidak ada yang cocok dengan kata kunci.' : 'Tidak ada karyawan yang berulang tahun pada bulan ini.' }}
                        </div>
                    @else
                        <div class="divide-y divide-edge">
                            @foreach ($this->perTanggal as $tanggal => $daftar)
                                @php $t = Carbon::parse($tanggal); $pertama = $daftar[0]; @endphp
                                <div class="flex gap-4 px-5 py-4 {{ $pertama['hari_ini'] ? 'bg-primary/5' : '' }}" wire:key="tgl-{{ $tanggal }}">
                                    <div class="w-14 shrink-0 text-center">
                                        <p class="text-2xl font-semibold leading-none {{ $pertama['hari_ini'] ? 'text-primary' : 'text-bright' }}">{{ $t->day }}</p>
                                        <p class="mt-1 text-[11px] uppercase tracking-wide {{ $pertama['akhir_pekan'] ? 'text-danger' : 'text-dim' }}">{{ $t->translatedFormat('D') }}</p>
                                    </div>
                                    <ul class="min-w-0 flex-1 divide-y divide-edge/60">
                                        @foreach ($daftar as $b)
                                            @php [$teksJarak, $kelasJarak] = $labelJarak($b['jarak']); @endphp
                                            <li class="flex items-center gap-3 py-2 first:pt-0 last:pb-0" wire:key="ut-{{ $b['id'] }}">
                                                @if ($b['foto'])
                                                    <img src="{{ str_starts_with($b['foto'], 'http') ? $b['foto'] : rtrim(config('erp.url'), '/').$b['foto'] }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                                                @else
                                                    <span class="avatar h-9 w-9 text-xs">{{ strtoupper(mb_substr($b['nama'], 0, 2)) }}</span>
                                                @endif
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate text-sm font-medium text-bright">
                                                        @if ($hr && Route::has('employees.show'))
                                                            <a href="{{ route('employees.show', $b['id']) }}" class="hover:text-primary">{{ $b['nama'] }}</a>
                                                        @else
                                                            {{ $b['nama'] }}
                                                        @endif
                                                    </p>
                                                    <p class="truncate text-xs text-dim">
                                                        {{ $b['id'] }}@if ($b['departemen']) &middot; {{ $b['departemen'] }}@endif @if ($b['jabatan']) &middot; {{ $b['jabatan'] }}@endif
                                                    </p>
                                                </div>
                                                @if ($hr)
                                                    <div class="hidden text-right sm:block">
                                                        <p class="text-sm font-medium text-bright">Usia ke-{{ $b['usia'] }}</p>
                                                        <p class="text-xs text-dim">Lahir {{ Carbon::parse($b['lahir'])->translatedFormat('d M Y') }}</p>
                                                    </div>
                                                @endif
                                                <span class="pill {{ $kelasJarak }} shrink-0">{{ $teksJarak }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>

@once
    @push('scripts')
        <style>
            @media print {
                @page { size: A4 portrait; margin: 12mm; }
                aside, header, footer, .cetak-sembunyi { display: none !important; }
                .lg\:pl-64 { padding-left: 0 !important; }
                main { padding: 0 !important; }
                .cetak-tampil { display: block !important; margin-bottom: 8px; }
                #laporan-ulang-tahun .card { box-shadow: none; border-color: #ccc; break-inside: avoid; }
                #laporan-ulang-tahun .pill { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            }
        </style>
    @endpush
@endonce
