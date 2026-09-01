@php use App\Services\Erp\LeaveService; @endphp

<div wire:init="muat" class="mt-4">

    {{-- Penyaring --}}
    <div class="card card-body mb-4">
        <div class="flex flex-wrap items-end gap-3">
            @if (auth()->user()->bolehLihatSemua())
                <div>
                    <label class="form-label" for="lingkup">Tampilkan</label>
                    <select id="lingkup" wire:model.live="lingkup" class="form-select w-56">
                        <option value="saya">Pengajuan saya</option>
                        <option value="semua">Seluruh karyawan</option>
                    </select>
                </div>
            @endif

            <div>
                <label class="form-label" for="status-cuti">Status</label>
                <select id="status-cuti" wire:model.live="status" class="form-select w-48">
                    <option value="">Semua status</option>
                    @foreach (LeaveService::STATUS as $kode => $info)
                        <option value="{{ $kode }}">{{ $info['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <span wire:loading class="mb-2.5 text-xs text-primary">Memuat…</span>
        </div>
    </div>

    @if ($galat)
        <div class="card card-body text-sm text-red-700">{{ $galat }}</div>
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Nomor</th>
                            @if ($lingkup === 'semua')
                                <th class="px-5 py-3 font-medium">Karyawan</th>
                            @endif
                            <th class="px-5 py-3 font-medium">Jenis</th>
                            <th class="px-5 py-3 font-medium">Periode</th>
                            <th class="px-5 py-3 font-medium">Hari</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($data as $baris)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-dark">{{ $baris['name'] }}</p>
                                    <p class="mt-0.5 max-w-xs truncate text-xs text-slate-400" title="{{ $baris['description'] }}">
                                        {{ $baris['description'] ?: '—' }}
                                    </p>
                                </td>
                                @if ($lingkup === 'semua')
                                    <td class="px-5 py-3 text-slate-600">{{ $baris['employee_name'] ?? $baris['employee'] }}</td>
                                @endif
                                <td class="px-5 py-3 text-slate-600">{{ $baris['leave_type'] }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ \Illuminate\Support\Carbon::parse($baris['from_date'])->translatedFormat('d M Y') }}
                                    &ndash;
                                    {{ \Illuminate\Support\Carbon::parse($baris['to_date'])->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ rtrim(rtrim(number_format((float) ($baris['total_leave_days'] ?? 0), 1, ',', '.'), '0'), ',') }}
                                    @if (! empty($baris['half_day'])) <span class="text-xs text-slate-400">(½)</span> @endif
                                </td>
                                <td class="px-5 py-3">
                                    <x-badge :color="LeaveService::warnaStatus($baris['status'] ?? null)">
                                        {{ LeaveService::labelStatus($baris['status'] ?? null) }}
                                    </x-badge>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if (($baris['status'] ?? '') === 'Open')
                                        @if (auth()->user()->bolehMenyetujui())
                                            <button type="button" wire:click="tinjau('{{ $baris['name'] }}')"
                                                    class="text-sm font-medium text-primary hover:underline">Tinjau</button>
                                        @elseif (($baris['employee'] ?? '') === auth()->user()->employee_id)
                                            <button type="button" wire:click="batalkan('{{ $baris['name'] }}')"
                                                    wire:confirm="Batalkan pengajuan cuti ini?"
                                                    class="text-sm font-medium text-danger hover:underline">Batalkan</button>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-sm text-slate-400">
                                    @if (! $siap)
                                        Memuat pengajuan cuti…
                                    @elseif (! auth()->user()->punyaDataKaryawan() && $lingkup === 'saya')
                                        Akun Anda belum tertaut dengan data karyawan di ERP HPY.
                                    @else
                                        Belum ada pengajuan cuti.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($this->totalHalaman > 1)
                <div class="flex items-center justify-between border-t border-slate-200 px-5 py-3">
                    <p class="text-xs text-slate-500">Halaman {{ $halaman }} dari {{ $this->totalHalaman }}</p>
                    <div class="flex gap-2">
                        <button type="button" wire:click="keHalaman({{ $halaman - 1 }})" @disabled($halaman <= 1)
                                class="btn-outline px-3 py-1.5 text-xs disabled:opacity-40">Sebelumnya</button>
                        <button type="button" wire:click="keHalaman({{ $halaman + 1 }})" @disabled($halaman >= $this->totalHalaman)
                                class="btn-outline px-3 py-1.5 text-xs disabled:opacity-40">Berikutnya</button>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Jendela peninjauan --}}
    @if ($sedangDitinjau)
        @php $pengajuan = collect($data)->firstWhere('name', $sedangDitinjau); @endphp

        <div class="fixed inset-0 z-50 flex items-center justify-center bg-dark/50 p-4" wire:keydown.escape="tinjau(null)">
            <div class="w-full max-w-md rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-dark">Tinjau Pengajuan Cuti</h2>
                    <button type="button" wire:click="tinjau(null)" class="text-slate-400 hover:text-dark" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>
                </div>

                <div class="space-y-4 px-5 py-5">
                    @if ($pengajuan)
                        <dl class="space-y-2 rounded-lg bg-slate-50 p-4 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-500">Karyawan</dt>
                                <dd class="font-medium text-dark">{{ $pengajuan['employee_name'] ?? $pengajuan['employee'] }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Jenis</dt>
                                <dd class="text-dark">{{ $pengajuan['leave_type'] }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Periode</dt>
                                <dd class="text-dark">
                                    {{ \Illuminate\Support\Carbon::parse($pengajuan['from_date'])->translatedFormat('d M Y') }} &ndash;
                                    {{ \Illuminate\Support\Carbon::parse($pengajuan['to_date'])->translatedFormat('d M Y') }}
                                </dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Jumlah hari</dt>
                                <dd class="text-dark">{{ $pengajuan['total_leave_days'] }}</dd></div>
                            <div><dt class="text-slate-500">Alasan</dt>
                                <dd class="mt-1 whitespace-pre-line text-dark">{{ $pengajuan['description'] ?: '—' }}</dd></div>
                        </dl>
                    @endif

                    <div>
                        <label class="form-label" for="catatan">Catatan (opsional)</label>
                        <textarea id="catatan" wire:model="catatan" rows="2" class="form-textarea"
                                  placeholder="Catatan untuk karyawan…"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" wire:click="tinjau(null)" class="btn-outline">Batal</button>
                        <button type="button" wire:click="tolak('{{ $sedangDitinjau }}')" class="btn-danger"
                                wire:loading.attr="disabled">Tolak</button>
                        <button type="button" wire:click="setujui('{{ $sedangDitinjau }}')" class="btn-primary"
                                wire:loading.attr="disabled">Setujui</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
