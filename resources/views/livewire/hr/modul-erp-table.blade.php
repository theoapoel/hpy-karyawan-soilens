@php use App\Services\Erp\ModulErpService; @endphp

<div wire:init="muat">

    {{-- Penyaring --}}
    <div class="card card-body mb-4">
        <div class="flex flex-wrap items-end gap-3">
            @if (! empty($konfig['milik_karyawan']) && auth()->user()->bolehLihatSemua())
                <div>
                    <label class="form-label" for="lingkup-{{ $slug }}">Tampilkan</label>
                    <select id="lingkup-{{ $slug }}" wire:model.live="lingkup" class="form-select w-56">
                        <option value="saya">Milik saya</option>
                        <option value="semua">Seluruh karyawan</option>
                    </select>
                </div>
            @endif

            @if (isset($konfig['status']))
                <div>
                    <label class="form-label" for="status-{{ $slug }}">Status</label>
                    <select id="status-{{ $slug }}" wire:model.live="status" class="form-select w-56">
                        <option value="">Semua status</option>
                        @foreach ($konfig['status']['peta'] as $kode => $info)
                            <option value="{{ $kode }}">{{ $info['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <span wire:loading class="mb-2.5 text-xs text-primary"><x-spinner size="sm" label="Memuat…" /></span>
        </div>
    </div>

    @if ($galat)
        <div class="notice notice-red">{{ $galat }}</div>
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-edge text-sm">
                    <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-dim">
                        <tr>
                            @foreach ($konfig['kolom'] as $kolom)
                                <th class="px-5 py-3 font-medium">{{ $kolom['label'] }}</th>
                            @endforeach
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-edge">
                        @forelse ($data as $baris)
                            <tr class="align-top hover:bg-hover">
                                @foreach ($konfig['kolom'] as $kolom)
                                    <td class="px-5 py-3 {{ $loop->first ? 'font-medium text-bright' : 'text-body' }}">
                                        @if ($loop->first)
                                            <a href="{{ route('modul.show', [$slug, $baris['name']]) }}"
                                               class="hover:text-primary hover:underline">
                                                {{ $baris[$kolom['field']] ?? $baris['name'] }}
                                            </a>
                                        @else
                                            <span class="{{ ($kolom['tipe'] ?? '') === 'teks' ? 'block max-w-xs truncate' : '' }}">
                                                @include('hr.modul._nilai', ['tipe' => $kolom['tipe'] ?? 'teks', 'nilai' => $baris[$kolom['field']] ?? null, 'konfig' => $konfig])
                                            </span>
                                        @endif
                                    </td>
                                @endforeach

                                <td class="px-5 py-3 text-right">
                                    @php
                                        $aksi = $konfig['aksi_status'] ?? null;
                                        $statusKini = isset($konfig['status']) ? ($baris[$konfig['status']['field']] ?? null) : null;
                                        $bolehAksi = $aksi
                                            && ModulErpService::bolehUbahStatus(auth()->user(), $konfig)
                                            && (int) ($baris['docstatus'] ?? 0) === 0
                                            && (empty($aksi['dari']) || in_array($statusKini, $aksi['dari'], true));
                                    @endphp

                                    <div class="flex items-center justify-end gap-3">
                                        @if ($bolehAksi)
                                            @foreach ($aksi['pilihan'] as $kode => $labelAksi)
                                                @continue($kode === $statusKini)
                                                <button type="button"
                                                        wire:click="ubahStatus('{{ $baris['name'] }}', '{{ $kode }}')"
                                                        wire:confirm="{{ $labelAksi }} {{ $baris['name'] }}?"
                                                        class="text-sm font-medium {{ in_array($kode, ['Rejected', 'Cancelled', 'Invalid', 'Closed'], true) ? 'text-danger' : 'text-primary' }} hover:underline">
                                                    {{ $labelAksi }}
                                                </button>
                                            @endforeach
                                        @endif

                                        <a href="{{ route('modul.show', [$slug, $baris['name']]) }}"
                                           class="text-sm font-medium text-dim hover:text-primary hover:underline">Detail</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($konfig['kolom']) + 1 }}" class="px-5 py-12 text-center text-sm text-dim">
                                    @if (! $siap)
                                        <x-spinner label="Memuat data…" />
                                    @elseif (! auth()->user()->punyaDataKaryawan() && ! empty($konfig['milik_karyawan']) && $lingkup === 'saya')
                                        Akun Anda belum tertaut dengan data karyawan di ERP HPY.
                                    @else
                                        Belum ada data {{ $konfig['label'] }}.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($this->totalHalaman > 1)
                <div class="flex items-center justify-between border-t border-edge px-5 py-3">
                    <p class="text-xs text-dim">Halaman {{ $halaman }} dari {{ $this->totalHalaman }} &middot; {{ $total }} data</p>
                    <div class="flex gap-2">
                        <button type="button" wire:click="keHalaman({{ $halaman - 1 }})" @disabled($halaman <= 1)
                                class="btn-ghost btn-sm">Sebelumnya</button>
                        <button type="button" wire:click="keHalaman({{ $halaman + 1 }})" @disabled($halaman >= $this->totalHalaman)
                                class="btn-ghost btn-sm">Berikutnya</button>
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
