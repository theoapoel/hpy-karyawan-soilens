<div wire:init="muatSaldo">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @forelse ($saldo as $jenis => $sisa)
                <span class="rounded-lg bg-surface-2 px-3 py-1.5 text-xs text-body ring-1 ring-edge">
                    {{ $jenis }}:
                    <strong class="text-bright">{{ $sisa === null ? 'tidak tersedia' : rtrim(rtrim(number_format((float) $sisa, 1, ',', '.'), '0'), ',').' hari' }}</strong>
                </span>
            @empty
                <span class="text-xs text-dim">Saldo cuti belum tersedia di ERP HPY.</span>
            @endforelse
        </div>

        <button type="button" wire:click="buka" class="btn-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
            </svg>
            Ajukan Cuti
        </button>
    </div>

    {{-- Jendela formulir --}}
    @if ($terbuka)
        <div x-motion="scrim" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 backdrop-blur-sm p-4 sm:items-center"
             wire:keydown.escape="tutup">
            <div x-motion="modal" role="dialog" aria-modal="true" class="w-full max-w-lg rounded-xl border border-edge bg-surface shadow-xl" @click.outside="$wire.tutup()">
                <div class="flex items-center justify-between border-b border-edge px-5 py-4">
                    <h2 class="text-base font-semibold text-bright">Pengajuan Cuti</h2>
                    <button type="button" wire:click="tutup" class="text-dim hover:text-bright" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="ajukan" class="space-y-4 px-5 py-5">
                    @if ($galat)
                        <div class="notice notice-red">{{ $galat }}</div>
                    @endif

                    <div>
                        <label class="form-label" for="jenis">Jenis Cuti</label>
                        <select id="jenis" wire:model="leave_type" class="form-select">
                            <option value="">Pilih jenis cuti…</option>
                            @foreach ($jenisCuti as $jenis)
                                <option value="{{ $jenis }}">{{ $jenis }}</option>
                            @endforeach
                        </select>
                        @error('leave_type') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label" for="dari">Tanggal Mulai</label>
                            <input id="dari" type="date" wire:model.live="from_date" class="form-input">
                            @error('from_date') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="sampai">Tanggal Selesai</label>
                            <input id="sampai" type="date" wire:model.live="to_date" class="form-input">
                            @error('to_date') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-body">
                        <input type="checkbox" wire:model.live="half_day"
                               class="form-check">
                        Setengah hari
                    </label>

                    @if ($half_day)
                        <div>
                            <label class="form-label" for="tgl-setengah">Tanggal Setengah Hari</label>
                            <input id="tgl-setengah" type="date" wire:model="half_day_date" class="form-input">
                        </div>
                    @endif

                    <div class="rounded-lg bg-surface-2 px-4 py-2.5 text-sm text-body">
                        Total pengajuan: <strong class="text-bright">{{ $this->jumlahHari }} hari</strong>
                    </div>

                    <div>
                        <label class="form-label" for="alasan">Alasan</label>
                        <textarea id="alasan" wire:model="description" rows="3" class="form-textarea"
                                  placeholder="Tuliskan alasan pengajuan cuti…"></textarea>
                        @error('description') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2 border-t border-edge pt-4">
                        <button type="button" wire:click="tutup" class="btn-outline">Batal</button>
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="ajukan">Kirim Pengajuan</span>
                            <span wire:loading wire:target="ajukan">Mengirim…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
