@php
    use App\Services\Erp\LaporanKehadiranService as Kehadiran;
    use Illuminate\Support\Carbon;

    $pengguna = auth()->user();
    $hr = $pengguna->bolehLihatSemua();
    $laporan = $this->laporan;
    $galat = $this->galat;
    $rekap = $laporan['rekap'] ?? null;
    $baris = $laporan ? $this->barisTersaring : [];
    $perKaryawan = $laporan ? $this->perKaryawanTersaring : [];
    $angka = fn ($n, $d = 0) => number_format((float) $n, $d, ',', '.');
    $labelJenis = fn ($j) => $j === 'libur' ? 'Libur nasional' : 'Akhir pekan';
@endphp

<div wire:init="muat" id="laporan-kerja-libur" class="space-y-4" @cetak-siap.window="setTimeout(() => window.print(), 350)">

    <div class="cetak-tampil hidden">
        <h1 class="text-lg font-semibold text-bright">Kerja di Hari Libur {{ $laporan['periode'] ?? '' }}</h1>
        <p class="text-xs text-dim">{{ $pengguna->company ?: config('app.name') }}@if ($laporan && $laporan['filter']['department']) &middot; Departemen {{ $laporan['filter']['department'] }}@endif &middot; Dicetak {{ now()->translatedFormat('d F Y H:i') }}</p>
    </div>

    {{-- Penyaring --}}
    <div class="card card-body cetak-sembunyi">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="form-label" for="kl-dari">Dari</label>
                <input id="kl-dari" type="date" wire:model.live="dari" class="form-input w-40">
            </div>
            <div>
                <label class="form-label" for="kl-sampai">Sampai</label>
                <input id="kl-sampai" type="date" wire:model.live="sampai" class="form-input w-40">
            </div>
            <div class="flex gap-1">
                <button type="button" wire:click="preset('bulan-ini')" class="btn-ghost btn-sm">Bulan ini</button>
                <button type="button" wire:click="preset('bulan-lalu')" class="btn-ghost btn-sm">Bulan lalu</button>
                <button type="button" wire:click="preset('kuartal')" class="btn-ghost btn-sm">Kuartal</button>
                <button type="button" wire:click="preset('tahun')" class="btn-ghost btn-sm">Tahun ini</button>
            </div>

            @if ($hr)
                <div class="w-full sm:w-44">
                    <label class="form-label" for="kl-departemen">Departemen</label>
                    <select id="kl-departemen" wire:model.live="department" class="form-select" @disabled($employee !== '')>
                        <option value="">Semua departemen</option>
                        @foreach ($daftarDepartemen as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach
                    </select>
                </div>
                <div class="w-full sm:w-56">
                    <label class="form-label" for="kl-karyawan">Karyawan</label>
                    <select id="kl-karyawan" wire:model.live="employee" class="form-select">
                        <option value="">Semua karyawan</option>
                        @foreach ($daftarKaryawan as $k)<option value="{{ $k['id'] }}">{{ $k['nama'] }}</option>@endforeach
                    </select>
                </div>
                <div class="w-full sm:w-44">
                    <label class="form-label" for="kl-cari">Cari</label>
                    <input id="kl-cari" type="search" wire:model.live.debounce.400ms="cari" class="form-input" placeholder="Nama atau ID…">
                </div>
            @endif

            <div class="ml-auto flex flex-wrap items-end gap-2">
                <div class="inline-flex rounded-lg border border-edge bg-surface-2 p-0.5" role="tablist" aria-label="Tampilan">
                    @foreach (['rincian' => 'Rincian', 'karyawan' => 'Per karyawan', 'tanggal' => 'Per tanggal'] as $kode => $label)
                        <button type="button" role="tab" wire:click="ubahTampilan('{{ $kode }}')" aria-selected="{{ $tampilan === $kode ? 'true' : 'false' }}"
                                class="rounded-md px-3 py-1.5 text-xs font-medium transition {{ $tampilan === $kode ? 'bg-surface text-bright shadow-sm' : 'text-dim hover:text-bright' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <button type="button" wire:click="segarkan" class="icon-btn border border-edge" title="Baca ulang dari ERP HPY" aria-label="Segarkan data">
                    <svg class="h-4 w-4" wire:loading.class="animate-spin" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 12a9 9 0 11-2.64-6.36M21 3v6h-6"/></svg>
                </button>
                @if ($laporan)
                    <a href="{{ route('laporan-kerja-libur.excel', $this->parameterUnduh()) }}" class="btn-ghost" title="Unduh Excel">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v3h16v-3"/></svg>
                        Excel
                    </a>
                    <button type="button" wire:click="cetak" class="btn-ghost" title="Cetak atau simpan sebagai PDF">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v7H6z"/></svg>
                        Cetak
                    </button>
                @endif
            </div>
        </div>
        @if ($hr && ($cari !== '' || $employee !== '' || $department !== ''))
            <div class="mt-3 text-xs text-dim">Penyaring aktif. <button type="button" wire:click="bersihkan" class="link">Bersihkan</button></div>
        @endif
    </div>

    @if ($galat)
        <div class="notice notice-red" role="alert">{{ $galat }}</div>
    @elseif (! $siap || ! $laporan)
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-hidden="true">
            @for ($i = 0; $i < 4; $i++)<div class="card card-body h-24 animate-pulse"></div>@endfor
        </div>
        <div class="card card-body flex h-48 items-center justify-center text-sm text-dim">Menyusun laporan…</div>
    @else
        <div class="space-y-4 transition-opacity" wire:loading.class="opacity-60">

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="card card-body card-glow">
                    <p class="text-xs font-medium uppercase tracking-wide text-dim">Hari kerja di hari libur</p>
                    <p class="mt-1 text-4xl font-semibold text-bright">{{ $angka($rekap['hari'], fmod($rekap['hari'], 1) ? 1 : 0) }}</p>
                    <p class="mt-1 text-xs text-dim">{{ $angka($rekap['catatan']) }} catatan kehadiran &middot; {{ $laporan['periode'] }}</p>
                </div>
                <div class="card card-body">
                    <p class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-dim"><span class="h-2 w-2 rounded-full bg-primary"></span>Karyawan</p>
                    <p class="mt-1 text-2xl font-semibold text-bright">{{ $angka($rekap['karyawan']) }}</p>
                    <p class="mt-0.5 truncate text-xs text-dim">{{ $laporan['per_karyawan'] ? 'terbanyak: '.$laporan['per_karyawan'][0]['nama'].' ('.$angka($laporan['per_karyawan'][0]['hari'], fmod($laporan['per_karyawan'][0]['hari'], 1) ? 1 : 0).' hari)' : 'tidak ada' }}</p>
                </div>
                <div class="card card-body">
                    <p class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-dim"><span class="h-2 w-2 rounded-full bg-warning"></span>Akhir pekan / libur nasional</p>
                    <p class="mt-1 text-2xl font-semibold text-bright">{{ $angka($rekap['akhir_pekan']) }} <span class="text-base text-dim">/</span> {{ $angka($rekap['libur']) }}</p>
                    <p class="mt-0.5 text-xs text-dim">{{ $angka($rekap['karyawan_berdaftar']) }} dari {{ $angka($rekap['karyawan_total']) }} karyawan punya Holiday List</p>
                </div>
                <div class="card card-body">
                    <p class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-dim"><span class="h-2 w-2 rounded-full bg-success"></span>Jam kerja tercatat</p>
                    <p class="mt-1 text-2xl font-semibold text-bright">{{ $rekap['jam'] > 0 ? $angka($rekap['jam'], 1) : '–' }}</p>
                    <p class="mt-0.5 truncate text-xs text-dim">{{ $rekap['tanggal_tersibuk'] ? 'tersibuk: '.Carbon::parse($rekap['tanggal_tersibuk']['tanggal'])->translatedFormat('D, d M').' ('.$rekap['tanggal_tersibuk']['jumlah'].' orang)' : 'jam masuk/pulang belum tercatat' }}</p>
                </div>
            </div>

            @if ($rekap['jumlah_daftar_libur'] === 0)
                <div class="notice notice-primary text-xs">Belum ada Holiday List di ERP HPY untuk rentang ini, sehingga hanya akhir pekan ({{ implode(', ', array_map(fn ($d) => Carbon::create(2024, 1, 7)->addDays($d)->translatedFormat('l'), (array) config('laporan_kehadiran.akhir_pekan', [0, 6]))) }}) yang dihitung sebagai hari libur.</div>
            @elseif ($rekap['karyawan_berdaftar'] < $rekap['karyawan_total'])
                <div class="notice notice-amber text-xs">{{ $angka($rekap['karyawan_total'] - $rekap['karyawan_berdaftar']) }} karyawan belum memiliki Holiday List di ERP HPY; bagi mereka, hari libur dihitung dari akhir pekan pada konfigurasi.</div>
            @endif

            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-edge px-5 py-3">
                    <p class="text-sm text-dim"><strong class="text-bright">{{ $angka(count($baris)) }}</strong> catatan &middot; <strong class="text-bright">{{ $angka(count($perKaryawan)) }}</strong> karyawan</p>
                    <div class="flex items-center gap-3 text-xs text-dim"><span wire:loading><x-spinner size="sm" label="Memuat…" /></span><span class="hidden sm:inline">Data ERP HPY per {{ $laporan['dibuat'] }}</span></div>
                </div>

                @if (! $baris)
                    <div class="px-5 py-12 text-center text-sm text-dim">
                        {{ $cari !== '' ? 'Tidak ada yang cocok dengan kata kunci.' : 'Tidak ada karyawan yang bekerja pada hari libur di rentang ini.' }}
                    </div>
                @elseif ($tampilan === 'karyawan')
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-dim">
                                <tr>
                                    <th class="px-5 py-3 font-medium">Karyawan</th>
                                    <th class="px-3 py-3 font-medium">Departemen</th>
                                    <th class="px-3 py-3 text-right font-medium">Hari</th>
                                    <th class="px-3 py-3 text-right font-medium">Akhir pekan</th>
                                    <th class="px-3 py-3 text-right font-medium">Libur nasional</th>
                                    <th class="px-3 py-3 text-right font-medium">Jam</th>
                                    <th class="px-5 py-3 font-medium">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-edge">
                                @foreach ($perKaryawan as $k)
                                    <tr class="hover:bg-hover" wire:key="pk-{{ $k['id'] }}">
                                        <td class="px-5 py-2.5">
                                            <div class="flex items-center gap-3">
                                                <span class="avatar h-8 w-8 text-xs">{{ strtoupper(mb_substr($k['nama'], 0, 2)) }}</span>
                                                <div class="min-w-0"><p class="truncate font-medium text-bright">{{ $k['nama'] }}</p><p class="text-xs text-dim">{{ $k['id'] }}</p></div>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-body">{{ $k['departemen'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right font-semibold text-bright">{{ $angka($k['hari'], fmod($k['hari'], 1) ? 1 : 0) }}</td>
                                        <td class="num px-3 py-2.5 text-right text-body">{{ $k['akhir_pekan'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right text-body">{{ $k['libur'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right text-body">{{ $k['jam'] > 0 ? $angka($k['jam'], 1) : '–' }}</td>
                                        <td class="px-5 py-2.5 text-xs text-dim">{{ implode(', ', array_map(fn ($t) => Carbon::parse($t)->format('d/m'), $k['tanggal'])) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @elseif ($tampilan === 'tanggal')
                    @php $maks = max(1, collect($laporan['per_tanggal'])->max('jumlah')); @endphp
                    <ul class="divide-y divide-edge">
                        @foreach ($laporan['per_tanggal'] as $t)
                            <li class="flex items-center gap-4 px-5 py-3" wire:key="pt-{{ $t['tanggal'] }}">
                                <div class="w-24 shrink-0">
                                    <p class="font-medium text-bright">{{ Carbon::parse($t['tanggal'])->translatedFormat('d M Y') }}</p>
                                    <p class="text-xs {{ $t['jenis'] === 'libur' ? 'text-danger' : 'text-dim' }}">{{ $t['jenis'] === 'libur' ? $t['keterangan'] : $t['nama_hari'] }}</p>
                                </div>
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-hover" aria-hidden="true">
                                    <div class="h-full rounded-full {{ $t['jenis'] === 'libur' ? 'bg-danger' : 'bg-primary' }}" style="width: {{ round($t['jumlah'] / $maks * 100) }}%"></div>
                                </div>
                                <p class="num w-28 shrink-0 text-right text-sm"><strong class="text-bright">{{ $t['jumlah'] }}</strong> <span class="text-dim">orang</span>@if ($t['jam'] > 0) <span class="text-dim">&middot; {{ $angka($t['jam'], 1) }} jam</span>@endif</p>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-dim">
                                <tr>
                                    <th class="px-5 py-3 font-medium">Tanggal</th>
                                    <th class="px-3 py-3 font-medium">Jenis libur</th>
                                    <th class="px-3 py-3 font-medium">Karyawan</th>
                                    <th class="px-3 py-3 font-medium">Departemen</th>
                                    <th class="px-3 py-3 font-medium">Status</th>
                                    <th class="px-3 py-3 font-medium">Masuk</th>
                                    <th class="px-3 py-3 font-medium">Pulang</th>
                                    <th class="px-3 py-3 text-right font-medium">Jam</th>
                                    <th class="px-5 py-3 font-medium">Dokumen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-edge">
                                @foreach ($baris as $b)
                                    <tr class="hover:bg-hover" wire:key="kl-{{ $b['nomor'] }}">
                                        <td class="whitespace-nowrap px-5 py-2.5 text-body"><span class="num">{{ Carbon::parse($b['tanggal'])->format('d/m/Y') }}</span> <span class="text-xs text-dim">{{ Carbon::parse($b['tanggal'])->translatedFormat('D') }}</span></td>
                                        <td class="px-3 py-2.5"><span class="pill {{ $b['jenis'] === 'libur' ? 'pill-red' : 'pill-gray' }}" @if ($b['daftar_libur']) title="Holiday List: {{ $b['daftar_libur'] }}" @endif>{{ $b['jenis'] === 'libur' ? $b['keterangan'] : 'Libur mingguan ('.$b['keterangan'].')' }}</span></td>
                                        <td class="px-3 py-2.5"><p class="font-medium text-bright">{{ $b['nama'] }}</p><p class="text-xs text-dim">{{ $b['id'] }}</p></td>
                                        <td class="px-3 py-2.5 text-body">{{ $b['departemen'] ?: '–' }}</td>
                                        <td class="px-3 py-2.5"><span class="pill {{ $b['status'] === 'Half Day' ? 'pill-amber' : 'pill-green' }}">{{ $b['label_status'] }}</span></td>
                                        <td class="num px-3 py-2.5 text-body">{{ $b['masuk'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-body">{{ $b['pulang'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right text-body">{{ $b['jam'] > 0 ? $angka($b['jam'], 1) : '–' }}</td>
                                        <td class="px-5 py-2.5 text-xs text-dim">{{ $b['nomor'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

@once
    @push('scripts')
        <style>
            @media print {
                @page { size: A4 landscape; margin: 10mm; }
                aside, header, footer, .cetak-sembunyi { display: none !important; }
                .lg\:pl-64 { padding-left: 0 !important; }
                main { padding: 0 !important; }
                .cetak-tampil { display: block !important; margin-bottom: 8px; }
                #laporan-kerja-libur .card { box-shadow: none; border-color: #ccc; break-inside: avoid; }
                #laporan-kerja-libur .pill { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            }
        </style>
    @endpush
@endonce
