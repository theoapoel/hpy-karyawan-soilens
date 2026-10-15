@php
    use App\Services\Erp\LeaveAllocationService;
    use Illuminate\Support\Carbon;

    $pengguna = auth()->user();
    $hr = $pengguna->bolehLihatSemua();
    $semua = $hr && $lingkup === 'semua';
    $hari = fn ($n) => rtrim(rtrim(number_format((float) $n, 1, ',', '.'), '0'), ',');
    $tgl = fn ($t) => $t ? Carbon::parse($t)->translatedFormat('d M Y') : '—';
    $rekap = $this->rekap;
    $totalAlokasi = array_sum(array_column($rekap, 'dialokasikan'));
    $totalSisa = array_sum(array_column($rekap, 'sisa'));
    $totalPakai = array_sum(array_column($rekap, 'terpakai'));
@endphp

<div wire:init="muat" class="space-y-4">

    {{-- Penyaring --}}
    <div class="card card-body">
        <div class="flex flex-wrap items-end gap-3">
            @if ($hr)
                <div>
                    <label class="form-label" for="al-lingkup">Tampilkan</label>
                    <select id="al-lingkup" wire:model.live="lingkup" class="form-select w-52">
                        <option value="saya">Alokasi saya</option>
                        <option value="semua">Seluruh karyawan</option>
                    </select>
                </div>
            @endif

            <div>
                <label class="form-label" for="al-tahun">Tahun</label>
                <select id="al-tahun" wire:model.live="tahun" class="form-select w-28">
                    <option value="">Semua</option>
                    @foreach ($this->daftarTahun as $t)
                        <option value="{{ $t }}">{{ $t }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label" for="al-jenis">Jenis cuti</label>
                <select id="al-jenis" wire:model.live="leaveType" class="form-select w-48">
                    <option value="">Semua jenis</option>
                    @foreach ($this->jenisCuti as $j)
                        <option value="{{ $j }}">{{ $j }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label" for="al-status">Status</label>
                <select id="al-status" wire:model.live="docstatus" class="form-select w-40">
                    <option value="">Semua status</option>
                    @foreach (LeaveAllocationService::STATUS as $kode => $info)
                        <option value="{{ $kode }}">{{ $info['label'] }}</option>
                    @endforeach
                </select>
            </div>

            @if ($semua)
                <div class="w-full sm:w-52">
                    <label class="form-label" for="al-cari">Cari karyawan</label>
                    <input id="al-cari" type="search" wire:model.live.debounce.400ms="cari" class="form-input" placeholder="Nama karyawan…">
                </div>
            @endif

            <div class="ml-auto flex items-end gap-2">
                <span wire:loading class="mb-2.5 text-xs text-primary"><x-spinner size="sm" label="Memuat…" /></span>
                <button type="button" wire:click="segarkan" class="icon-btn border border-edge" title="Baca ulang dari ERP HPY" aria-label="Segarkan data">
                    <svg class="h-4 w-4" wire:loading.class="animate-spin" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 12a9 9 0 11-2.64-6.36M21 3v6h-6"/></svg>
                </button>
            </div>
        </div>
    </div>

    @if ($galat)
        <div class="notice notice-red" role="alert">{{ $galat }}</div>
    @else
        {{-- Rekap per jenis cuti (hanya alokasi aktif) --}}
        @if ($siap && $rekap)
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="card card-body card-glow">
                    <p class="text-xs font-medium uppercase tracking-wide text-dim">Dialokasikan</p>
                    <p class="mt-1 text-3xl font-semibold text-bright">{{ $hari($totalAlokasi) }} <span class="text-base font-normal text-dim">hari</span></p>
                    <p class="mt-1 text-xs text-dim">{{ $semua ? 'seluruh karyawan' : 'jatah Anda' }}{{ $tahun ? ' pada '.$tahun : '' }}, alokasi aktif</p>
                </div>
                <div class="card card-body">
                    <p class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-dim"><span class="h-2 w-2 rounded-full bg-warning"></span>Terpakai</p>
                    <p class="mt-1 text-2xl font-semibold text-bright">{{ $hari($totalPakai) }} <span class="text-sm font-normal text-dim">hari</span></p>
                    <p class="mt-0.5 text-xs text-dim">{{ $totalAlokasi > 0 ? round($totalPakai / $totalAlokasi * 100).'% dari jatah' : '—' }}</p>
                </div>
                <div class="card card-body">
                    <p class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-dim"><span class="h-2 w-2 rounded-full bg-success"></span>Sisa</p>
                    <p class="mt-1 text-2xl font-semibold text-bright">{{ $hari($totalSisa) }} <span class="text-sm font-normal text-dim">hari</span></p>
                    <p class="mt-0.5 text-xs text-dim">{{ $totalAlokasi > 0 ? round($totalSisa / $totalAlokasi * 100).'% masih tersedia' : '—' }}</p>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($rekap as $r)
                    <button type="button" wire:click="$set('leaveType', '{{ $r['leave_type'] }}')"
                            class="card card-body text-left transition hover:border-primary {{ $leaveType === $r['leave_type'] ? 'ring-2 ring-primary/40' : '' }}"
                            wire:key="rekap-{{ md5($r['leave_type']) }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-bright">{{ $r['leave_type'] }}</p>
                                <p class="text-xs text-dim">{{ $semua ? $r['karyawan'].' karyawan &middot; ' : '' }}{{ $r['jumlah'] }} alokasi</p>
                            </div>
                            <span class="num shrink-0 text-xl font-semibold text-bright">{{ $hari($r['sisa']) }}<span class="text-xs font-normal text-dim">/{{ $hari($r['dialokasikan']) }}</span></span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-hover" aria-hidden="true">
                            <div class="h-full rounded-full bg-success" style="width: {{ $r['dialokasikan'] > 0 ? round($r['sisa'] / $r['dialokasikan'] * 100) : 0 }}%"></div>
                        </div>
                        <p class="mt-1.5 text-xs text-dim">Terpakai {{ $hari($r['terpakai']) }} hari</p>
                    </button>
                @endforeach
            </div>
        @endif

        {{-- Tabel alokasi --}}
        <div class="card overflow-hidden transition-opacity" wire:loading.class="opacity-60">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-edge px-5 py-3">
                <p class="text-sm text-dim"><strong class="text-bright">{{ number_format($total, 0, ',', '.') }}</strong> alokasi cuti</p>
                <span class="text-xs text-dim">Sumber: Leave Allocation, ERP HPY</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-edge text-sm">
                    <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-dim">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nomor</th>
                            @if ($semua)
                                <th class="px-5 py-3 font-medium">Karyawan</th>
                            @endif
                            <th class="px-5 py-3 font-medium">Jenis</th>
                            <th class="px-5 py-3 font-medium">Periode</th>
                            <th class="px-5 py-3 text-right font-medium">Alokasi</th>
                            <th class="px-5 py-3 text-right font-medium">Terpakai</th>
                            <th class="px-5 py-3 font-medium">Sisa</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-edge">
                        @forelse ($data as $a)
                            <tr class="align-top hover:bg-hover" wire:key="al-{{ $a['name'] }}">
                                <td class="px-5 py-3">
                                    @if ($hr)
                                        <a href="{{ route('modul.show', ['leave-allocation', $a['name']]) }}" class="font-medium text-bright hover:text-primary" title="Buka rincian: ajukan atau batalkan alokasi">{{ $a['name'] }}</a>
                                    @else
                                        <p class="font-medium text-bright">{{ $a['name'] }}</p>
                                    @endif
                                    @if ($a['leave_period'])
                                        <p class="mt-0.5 text-xs text-dim">{{ $a['leave_period'] }}</p>
                                    @endif
                                </td>
                                @if ($semua)
                                    <td class="px-5 py-3">
                                        <p class="text-body">
                                            @if (Route::has('employees.show'))
                                                <a href="{{ route('employees.show', $a['employee']) }}" class="hover:text-primary">{{ $a['employee_name'] ?: $a['employee'] }}</a>
                                            @else
                                                {{ $a['employee_name'] ?: $a['employee'] }}
                                            @endif
                                        </p>
                                        <p class="text-xs text-dim">{{ $a['employee'] }}{{ $a['department'] ? ' · '.$a['department'] : '' }}</p>
                                    </td>
                                @endif
                                <td class="px-5 py-3 text-body">{{ $a['leave_type'] }}</td>
                                <td class="px-5 py-3 text-body whitespace-nowrap">
                                    {{ $tgl($a['from_date']) }} &ndash; {{ $tgl($a['to_date']) }}
                                    @if ($a['berlaku'])
                                        <span class="pill pill-primary ml-1">Berjalan</span>
                                    @endif
                                </td>
                                <td class="num px-5 py-3 text-right text-body">
                                    {{ $hari($a['total_leaves_allocated']) }}
                                    @if ($a['carry_forward'] && $a['carry_forwarded_leaves_count'] > 0)
                                        <p class="text-xs text-dim" title="Sisa tahun lalu yang dibawa">+{{ $hari($a['carry_forwarded_leaves_count']) }} bawaan</p>
                                    @endif
                                </td>
                                <td class="num px-5 py-3 text-right text-body">{{ $hari($a['terpakai']) }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="num w-8 text-right font-medium text-bright">{{ $hari($a['unused_leaves']) }}</span>
                                        <div class="h-1.5 w-20 overflow-hidden rounded-full bg-hover" aria-hidden="true">
                                            <div class="h-full rounded-full {{ $a['persen_sisa'] > 30 ? 'bg-success' : ($a['persen_sisa'] > 0 ? 'bg-warning' : 'bg-danger') }}" style="width: {{ $a['persen_sisa'] }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <x-badge :color="LeaveAllocationService::warnaStatus($a['docstatus'])">
                                        {{ LeaveAllocationService::labelStatus($a['docstatus']) }}
                                    </x-badge>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <button type="button" wire:click="buka('{{ $a['name'] }}')" class="text-sm font-medium text-primary hover:underline">
                                        {{ $dibuka === $a['name'] ? 'Tutup' : 'Rincian' }}
                                    </button>
                                </td>
                            </tr>
                            @if ($dibuka === $a['name'])
                                <tr class="bg-surface-2/60" wire:key="al-detail-{{ $a['name'] }}">
                                    <td colspan="{{ $semua ? 9 : 8 }}" class="px-5 py-4">
                                        <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                            <div><dt class="text-xs text-dim">Alokasi baru</dt><dd class="text-bright">{{ $hari($a['new_leaves_allocated']) }} hari</dd></div>
                                            <div><dt class="text-xs text-dim">Bawaan tahun lalu</dt><dd class="text-bright">{{ $a['carry_forward'] ? $hari($a['carry_forwarded_leaves_count']).' hari' : 'Tidak' }}</dd></div>
                                            <div><dt class="text-xs text-dim">Total alokasi</dt><dd class="text-bright">{{ $hari($a['total_leaves_allocated']) }} hari</dd></div>
                                            <div><dt class="text-xs text-dim">Sisa</dt><dd class="text-bright">{{ $hari($a['unused_leaves']) }} hari ({{ $a['persen_sisa'] }}%)</dd></div>
                                            <div><dt class="text-xs text-dim">Periode cuti</dt><dd class="text-bright">{{ $a['leave_period'] ?: '—' }}</dd></div>
                                            <div><dt class="text-xs text-dim">Kebijakan cuti</dt><dd class="text-bright">{{ $a['leave_policy'] ?: '—' }}</dd></div>
                                            <div><dt class="text-xs text-dim">Penetapan kebijakan</dt><dd class="text-bright">{{ $a['leave_policy_assignment'] ?: '—' }}</dd></div>
                                            <div><dt class="text-xs text-dim">Perusahaan</dt><dd class="text-bright">{{ $a['company'] ?: '—' }}</dd></div>
                                            <div class="sm:col-span-2 lg:col-span-4"><dt class="text-xs text-dim">Keterangan</dt><dd class="whitespace-pre-line text-bright">{{ $a['description'] ?: '—' }}</dd></div>
                                            <div><dt class="text-xs text-dim">Dibuat</dt><dd class="text-bright">{{ $a['creation'] ? Carbon::parse($a['creation'])->translatedFormat('d M Y H:i') : '—' }}</dd></div>
                                            <div><dt class="text-xs text-dim">Diubah</dt><dd class="text-bright">{{ $a['modified'] ? Carbon::parse($a['modified'])->translatedFormat('d M Y H:i') : '—' }}</dd></div>
                                        </dl>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="{{ $semua ? 9 : 8 }}" class="px-5 py-12 text-center text-sm text-dim">
                                    @if (! $siap)
                                        <x-spinner label="Memuat alokasi cuti…" />
                                    @elseif (! $pengguna->punyaDataKaryawan() && ! $semua)
                                        Akun Anda belum tertaut dengan data karyawan di ERP HPY.
                                    @else
                                        Tidak ada alokasi cuti yang cocok dengan penyaring.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($this->totalHalaman > 1)
                <div class="flex items-center justify-between border-t border-edge px-5 py-3">
                    <p class="text-xs text-dim">Halaman {{ $halaman }} dari {{ $this->totalHalaman }}</p>
                    <div class="flex gap-2">
                        <button type="button" wire:click="keHalaman({{ $halaman - 1 }})" @disabled($halaman <= 1) class="btn-ghost btn-sm">Sebelumnya</button>
                        <button type="button" wire:click="keHalaman({{ $halaman + 1 }})" @disabled($halaman >= $this->totalHalaman) class="btn-ghost btn-sm">Berikutnya</button>
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
