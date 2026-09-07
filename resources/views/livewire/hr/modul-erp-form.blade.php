@php use App\Services\Erp\ModulErpService; @endphp

<div>
    @if (ModulErpService::bolehMembuat(auth()->user(), $konfig))
        <button type="button" wire:click="buka" class="btn-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
            </svg>
            Buat {{ $konfig['label'] }}
        </button>
    @endif

    {{-- Jendela formulir --}}
    @if ($terbuka)
        <div x-motion="scrim" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 backdrop-blur-sm p-4 sm:items-center"
             wire:keydown.escape="tutup">
            <div x-motion="modal" role="dialog" aria-modal="true" class="my-8 w-full max-w-2xl rounded-xl border border-edge bg-surface shadow-xl" @click.outside="$wire.tutup()">
                <div class="flex items-center justify-between border-b border-edge px-5 py-4">
                    <h2 class="text-base font-semibold text-bright">Buat {{ $konfig['label'] }}</h2>
                    <button type="button" wire:click="tutup" class="text-dim hover:text-bright" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="simpan" class="space-y-4 px-5 py-5">
                    @if ($galat)
                        <div class="notice notice-red">{{ $galat }}</div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($konfig['form'] as $field)
                            @php
                                $nama = $field['field'];
                                $id = "f-{$slug}-{$nama}";
                                $lebar = in_array($field['tipe'], ['textarea', 'editor'], true) ? 'sm:col-span-2' : '';
                            @endphp

                            <div class="{{ $lebar }}">
                                <label class="form-label" for="{{ $id }}">
                                    {{ $field['label'] }}
                                    @if (! empty($field['wajib'])) <span class="text-danger">*</span> @endif
                                </label>

                                @switch($field['tipe'])
                                    @case('textarea')
                                    @case('editor')
                                        <textarea id="{{ $id }}" wire:model="isian.{{ $nama }}" rows="3" class="form-textarea"></textarea>
                                        @break

                                    @case('tanggal')
                                        <input id="{{ $id }}" type="date" wire:model="isian.{{ $nama }}" class="form-input">
                                        @break

                                    @case('waktu')
                                        <input id="{{ $id }}" type="datetime-local" wire:model="isian.{{ $nama }}" class="form-input">
                                        @break

                                    @case('angka')
                                        <input id="{{ $id }}" type="number" step="any" wire:model="isian.{{ $nama }}" class="form-input">
                                        @break

                                    @case('uang')
                                        <input id="{{ $id }}" type="number" step="1" min="0" wire:model="isian.{{ $nama }}" class="form-input">
                                        @break

                                    @case('centang')
                                        <label class="mt-2 flex items-center gap-2 text-sm text-body">
                                            <input id="{{ $id }}" type="checkbox" wire:model="isian.{{ $nama }}"
                                                   class="form-check">
                                            Ya
                                        </label>
                                        @break

                                    @case('pilih')
                                        <select id="{{ $id }}" wire:model="isian.{{ $nama }}" class="form-select">
                                            <option value="">Pilih…</option>
                                            @foreach ($field['pilihan'] as $kode => $labelOpsi)
                                                <option value="{{ $kode }}">{{ $labelOpsi }}</option>
                                            @endforeach
                                        </select>
                                        @break

                                    @case('link')
                                        <select id="{{ $id }}" wire:model="isian.{{ $nama }}" class="form-select">
                                            <option value="">Pilih…</option>
                                            @foreach ($opsi[$nama] ?? [] as $kode => $labelOpsi)
                                                <option value="{{ $kode }}">{{ $labelOpsi }}</option>
                                            @endforeach
                                        </select>
                                        @if (empty($opsi[$nama]))
                                            <p class="form-help">Data {{ $field['doctype'] }} belum tersedia di ERP HPY.</p>
                                        @endif
                                        @break

                                    @default
                                        <input id="{{ $id }}" type="text" wire:model="isian.{{ $nama }}" class="form-input">
                                @endswitch
                            </div>
                        @endforeach
                    </div>

                    {{-- Tabel anak sederhana (mis. daftar KRA) --}}
                    @if ($anakForm = $konfig['anak_form'] ?? null)
                        <div class="rounded-lg border border-edge p-4">
                            <p class="form-label">{{ $anakForm['label'] }}</p>

                            <div class="space-y-2">
                                @foreach ($anak as $indeks => $baris)
                                    <div class="flex items-end gap-2">
                                        @foreach ($anakForm['kolom'] as $kolom)
                                            <div class="{{ $loop->first ? 'min-w-36 flex-1' : 'w-28' }}">
                                                @if ($indeks === 0)
                                                    <label class="mb-1 block text-xs text-dim">{{ $kolom['label'] }}</label>
                                                @endif

                                                @if (($kolom['tipe'] ?? '') === 'link')
                                                    <select wire:model="anak.{{ $indeks }}.{{ $kolom['field'] }}" class="form-select">
                                                        <option value="">Pilih…</option>
                                                        @foreach ($opsi['anak.'.$kolom['field']] ?? [] as $kode => $labelOpsi)
                                                            <option value="{{ $kode }}">{{ $labelOpsi }}</option>
                                                        @endforeach
                                                    </select>
                                                @elseif (($kolom['tipe'] ?? '') === 'tanggal')
                                                    <input type="date" wire:model="anak.{{ $indeks }}.{{ $kolom['field'] }}" class="form-input">
                                                @elseif (($kolom['tipe'] ?? '') === 'angka')
                                                    <input type="number" step="any" wire:model="anak.{{ $indeks }}.{{ $kolom['field'] }}" class="form-input">
                                                @else
                                                    <input type="text" wire:model="anak.{{ $indeks }}.{{ $kolom['field'] }}" class="form-input">
                                                @endif
                                            </div>
                                        @endforeach

                                        <button type="button" wire:click="hapusBaris({{ $indeks }})"
                                                class="mb-1 text-dim hover:text-danger" aria-label="Hapus baris"
                                                @disabled(count($anak) <= 1)>
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                                            </svg>
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                            <button type="button" wire:click="tambahBaris" class="btn-ghost btn-sm mt-3">
                                + Tambah Baris
                            </button>
                        </div>
                    @endif

                    <div class="flex justify-end gap-2 border-t border-edge pt-4">
                        <button type="button" wire:click="tutup" class="btn-outline">Batal</button>
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="simpan">Simpan</span>
                            <span wire:loading wire:target="simpan">Menyimpan…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
