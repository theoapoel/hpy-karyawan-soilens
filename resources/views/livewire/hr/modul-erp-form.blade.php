@php use App\Services\Erp\ModulErpService; @endphp

<div>
    @if ($modeUbah)
        <button type="button" wire:click="buka" class="btn-outline">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h4l10-10-4-4L4 16v4zM13 7l4 4"/>
            </svg>
            Ubah
        </button>
    @elseif (ModulErpService::bolehMembuat(auth()->user(), $konfig))
        <button type="button" wire:click="buka" class="btn-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
            </svg>
            Buat {{ $konfig['label'] }}
        </button>
    @endif

    {{-- Jendela formulir --}}
    @if ($terbuka)
        @php $lebarModal = $tabelAnak ? 'max-w-4xl' : 'max-w-2xl'; @endphp
        <div x-motion="scrim" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 backdrop-blur-sm p-4 sm:items-center"
             wire:keydown.escape="tutup">
            <div x-motion="modal" role="dialog" aria-modal="true" class="my-8 w-full {{ $lebarModal }} rounded-xl border border-edge bg-surface shadow-xl" @click.outside="$wire.tutup()">
                <div class="flex items-center justify-between border-b border-edge px-5 py-4">
                    <h2 class="text-base font-semibold text-bright">
                        {{ $modeUbah ? 'Ubah '.$konfig['label'].' '.$nomor : 'Buat '.$konfig['label'] }}
                    </h2>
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

                    @if (! empty($konfig['petunjuk_form']))
                        <div class="notice notice-primary text-sm">{{ $konfig['petunjuk_form'] }}</div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($fieldForm as $field)
                            @php
                                $nama = $field['field'];
                                $id = "f-{$slug}-{$nama}";
                                $lebar = in_array($field['tipe'], ['textarea', 'editor', 'kode'], true) ? 'sm:col-span-2' : '';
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

                                    @case('kode')
                                        <textarea id="{{ $id }}" wire:model="isian.{{ $nama }}" rows="3" class="form-textarea font-mono text-xs" spellcheck="false"></textarea>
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

                                @if (! empty($field['bantuan']))
                                    <p class="form-help">{{ $field['bantuan'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- Tabel anak (mis. daftar KRA, komponen pendapatan/potongan) --}}
                    @foreach ($tabelAnak as $tabel)
                        @php $namaTabel = $tabel['field']; @endphp
                        <div class="rounded-lg border border-edge p-4">
                            <p class="form-label">
                                {{ $tabel['label'] }}
                                @if (! empty($tabel['wajib'])) <span class="text-danger">*</span> @endif
                            </p>

                            <div class="space-y-2 overflow-x-auto">
                                @foreach ($anak[$namaTabel] ?? [] as $indeks => $baris)
                                    <div class="flex min-w-max items-end gap-2">
                                        @foreach ($tabel['kolom'] as $kolom)
                                            @php
                                                $tipeKolom = $kolom['tipe'] ?? 'teks';
                                                $lebarKolom = $kolom['lebar'] ?? ($loop->first ? 'min-w-44 flex-1' : ($tipeKolom === 'centang' ? 'w-20' : 'w-32'));
                                                $model = "anak.{$namaTabel}.{$indeks}.{$kolom['field']}";
                                            @endphp
                                            <div class="{{ $lebarKolom }}">
                                                @if ($indeks === 0)
                                                    <label class="mb-1 block text-xs text-dim">{{ $kolom['label'] }}</label>
                                                @endif

                                                @switch($tipeKolom)
                                                    @case('link')
                                                        <select wire:model="{{ $model }}" class="form-select">
                                                            <option value="">Pilih…</option>
                                                            @foreach ($opsi[$namaTabel.'.'.$kolom['field']] ?? [] as $kode => $labelOpsi)
                                                                <option value="{{ $kode }}">{{ $labelOpsi }}</option>
                                                            @endforeach
                                                        </select>
                                                        @break

                                                    @case('pilih')
                                                        <select wire:model="{{ $model }}" class="form-select">
                                                            <option value="">Pilih…</option>
                                                            @foreach ($kolom['pilihan'] as $kode => $labelOpsi)
                                                                <option value="{{ $kode }}">{{ $labelOpsi }}</option>
                                                            @endforeach
                                                        </select>
                                                        @break

                                                    @case('tanggal')
                                                        <input type="date" wire:model="{{ $model }}" class="form-input">
                                                        @break

                                                    @case('angka')
                                                        <input type="number" step="any" wire:model="{{ $model }}" class="form-input">
                                                        @break

                                                    @case('uang')
                                                        <input type="number" step="1" min="0" wire:model="{{ $model }}" class="form-input">
                                                        @break

                                                    @case('centang')
                                                        <label class="flex h-10 items-center justify-center">
                                                            <input type="checkbox" wire:model="{{ $model }}" class="form-check" title="{{ $kolom['label'] }}">
                                                        </label>
                                                        @break

                                                    @case('kode')
                                                        <input type="text" wire:model="{{ $model }}" class="form-input font-mono text-xs" spellcheck="false" placeholder="{{ $kolom['placeholder'] ?? '' }}">
                                                        @break

                                                    @default
                                                        <input type="text" wire:model="{{ $model }}" class="form-input">
                                                @endswitch
                                            </div>
                                        @endforeach

                                        <button type="button" wire:click="hapusBaris('{{ $namaTabel }}', {{ $indeks }})"
                                                class="mb-1 text-dim hover:text-danger" aria-label="Hapus baris"
                                                @disabled(count($anak[$namaTabel]) <= 1)>
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                                            </svg>
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                            @if (! empty($tabel['bantuan']))
                                <p class="form-help mt-2">{{ $tabel['bantuan'] }}</p>
                            @endif

                            <button type="button" wire:click="tambahBaris('{{ $namaTabel }}')" class="btn-ghost btn-sm mt-3">
                                + Tambah Baris
                            </button>
                        </div>
                    @endforeach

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
