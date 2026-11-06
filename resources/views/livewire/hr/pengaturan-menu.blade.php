<form wire:submit="simpan" class="space-y-5" x-data="{ terlihat: $wire.entangle('terlihat') }">
    <div class="notice notice-primary">
        Hilangkan centang untuk menyembunyikan menu dari sidebar. Pengaturan berlaku untuk semua pengguna,
        termasuk Administrator. Halaman yang disembunyikan tetap bisa dibuka lewat alamat langsung oleh peran yang berhak.
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        {{-- Menu utama --}}
        <section class="card lg:col-span-2" aria-labelledby="pm-utama">
            <div class="border-b border-edge px-5 py-4">
                <h2 id="pm-utama" class="text-sm font-semibold text-bright">Menu utama</h2>
                <p class="mt-0.5 text-xs text-dim">Tautan langsung di bagian atas sidebar.</p>
            </div>
            <div class="card-body grid gap-x-6 gap-y-1 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($daftar['utama'] as $item)
                    @php $id = 'pm-'.md5($item['kunci']); @endphp
                    <label for="{{ $id }}" class="flex min-h-11 items-center gap-3 rounded-lg px-2 py-1.5 text-sm transition-colors hover:bg-hover {{ $item['wajib'] ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }}">
                        @if ($item['wajib'])
                            <input id="{{ $id }}" type="checkbox" class="form-check" checked disabled>
                        @else
                            <input id="{{ $id }}" type="checkbox" class="form-check" value="{{ $item['kunci'] }}" x-model="terlihat">
                        @endif
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-bright">{{ $item['label'] }}</span>
                            <span class="block truncate text-xs text-dim">{{ $item['wajib'] ? 'Selalu tampil' : $item['peran'] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- Grup modul --}}
        @foreach ($daftar['grup'] as $grup)
            @php $idGrup = 'pm-'.md5($grup['kunci']); @endphp
            <section class="card" aria-labelledby="{{ $idGrup }}-judul">
                <label for="{{ $idGrup }}" class="flex cursor-pointer items-center gap-3 border-b border-edge px-5 py-4">
                    <input id="{{ $idGrup }}" type="checkbox" class="form-check" value="{{ $grup['kunci'] }}" x-model="terlihat">
                    <span class="min-w-0">
                        <span id="{{ $idGrup }}-judul" class="block text-sm font-semibold text-bright">{{ $grup['label'] }}</span>
                        <span class="block text-xs text-dim"
                              x-text="terlihat.includes(@js($grup['kunci'])) ? 'Grup ditampilkan' : 'Seluruh grup disembunyikan'">Grup</span>
                    </span>
                </label>
                <div class="card-body grid gap-x-6 gap-y-1 sm:grid-cols-2 transition-opacity duration-150 motion-reduce:transition-none"
                     :class="terlihat.includes(@js($grup['kunci'])) || 'opacity-50'">
                    @foreach ($grup['anak'] as $anak)
                        @php $id = 'pm-'.md5($anak['kunci']); @endphp
                        <label for="{{ $id }}" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg px-2 py-1.5 text-sm transition-colors hover:bg-hover">
                            <input id="{{ $id }}" type="checkbox" class="form-check" value="{{ $anak['kunci'] }}" x-model="terlihat">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-bright">{{ $anak['label'] }}</span>
                                <span class="block truncate text-xs text-dim">{{ $anak['peran'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-edge pt-4">
        <button type="button" class="btn-ghost" wire:click="tampilkanSemua" wire:loading.attr="disabled">Tampilkan Semua</button>
        <button type="submit" class="btn-primary" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="simpan">Simpan Pengaturan</span>
            <span wire:loading wire:target="simpan">Menyimpan…</span>
        </button>
    </div>
</form>
