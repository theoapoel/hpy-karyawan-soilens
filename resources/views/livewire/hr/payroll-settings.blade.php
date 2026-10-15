<div wire:init="muat">
    @if ($galat)
        <div class="notice notice-red">{{ $galat }}</div>
    @elseif (! $siap)
        <div class="card card-body py-12 text-center text-sm text-dim"><x-spinner label="Memuat pengaturan…" /></div>
    @else
        <form wire:submit="simpan" class="card card-body space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ($daftarField as $field => [$label, $tipe, $pilihan, $bantuan])
                    @php $id = 'ps-'.$field; @endphp
                    <div>
                        @if ($tipe === 'centang')
                            <label class="flex items-start gap-3 text-sm text-body" for="{{ $id }}">
                                <input id="{{ $id }}" type="checkbox" wire:model="isian.{{ $field }}" class="form-check mt-0.5">
                                <span>
                                    <span class="block font-medium text-bright">{{ $label }}</span>
                                    @if ($bantuan) <span class="block text-xs text-dim">{{ $bantuan }}</span> @endif
                                </span>
                            </label>
                        @else
                            <label class="form-label" for="{{ $id }}">{{ $label }}</label>

                            @if ($tipe === 'pilih')
                                <select id="{{ $id }}" wire:model="isian.{{ $field }}" class="form-select">
                                    <option value="">Pilih…</option>
                                    @foreach ($pilihan as $kode => $labelOpsi)
                                        <option value="{{ $kode }}">{{ $labelOpsi }}</option>
                                    @endforeach
                                </select>
                            @elseif ($tipe === 'angka')
                                <input id="{{ $id }}" type="number" step="any" min="0" wire:model="isian.{{ $field }}" class="form-input">
                            @else
                                <input id="{{ $id }}" type="text" wire:model="isian.{{ $field }}" class="form-input">
                            @endif

                            @if ($bantuan) <p class="form-help">{{ $bantuan }}</p> @endif
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="flex justify-end border-t border-edge pt-4">
                <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="simpan">Simpan Pengaturan</span>
                    <span wire:loading wire:target="simpan">Menyimpan…</span>
                </button>
            </div>
        </form>
    @endif
</div>
