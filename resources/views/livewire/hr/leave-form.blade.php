<div wire:init="muatSaldo">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @forelse ($saldo as $jenis => $sisa)
                <span class="rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-600 ring-1 ring-slate-200">
                    {{ $jenis }}:
                    <strong class="text-dark">{{ $sisa === null ? 'tidak tersedia' : rtrim(rtrim(number_format((float) $sisa, 1, ',', '.'), '0'), ',').' hari' }}</strong>
                </span>
            @empty
                <span class="text-xs text-slate-400">Saldo cuti belum tersedia di ERP HPY.</span>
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
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-dark/50 p-4 sm:items-center"
             wire:keydown.escape="tutup">
            <div class="w-full max-w-lg rounded-xl bg-white shadow-xl" @click.outside="$wire.tutup()">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-dark">Pengajuan Cuti</h2>
                    <button type="button" wire:click="tutup" class="text-slate-400 hover:text-dark" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="ajukan" class="space-y-4 px-5 py-5">
                    @if ($galat)
                        <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ $galat }}</div>
                    @endif

                    <div>
                        <label class="form-label" for="jenis">Jenis Cuti</label>
                        <select id="jenis" wire:model="leave_type" class="form-select">
                            <option value="">Pilih jenis cuti…</option>
                            @foreach ($jenisCuti as $jenis)
                                <option value="{{ $jenis }}">{{ $jenis }}</option>
                            @endforeach
                        </select>
                        @error('leave_type') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label" for="dari">Tanggal Mulai</label>
                            <input id="dari" type="date" wire:model.live="from_date" class="form-input">
                            @error('from_date') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="sampai">Tanggal Selesai</label>
                            <input id="sampai" type="date" wire:model.live="to_date" class="form-input">
                            @error('to_date') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" wire:model.live="half_day"
                               class="h-4 w-4 rounded border-slate-300 text-primary focus:ring-primary">
                        Setengah hari
                    </label>

                    @if ($half_day)
                        <div>
                            <label class="form-label" for="tgl-setengah">Tanggal Setengah Hari</label>
                            <input id="tgl-setengah" type="date" wire:model="half_day_date" class="form-input">
                        </div>
                    @endif

                    <div class="rounded-lg bg-slate-50 px-4 py-2.5 text-sm text-slate-600">
                        Total pengajuan: <strong class="text-dark">{{ $this->jumlahHari }} hari</strong>
                    </div>

                    <div>
                        <label class="form-label" for="alasan">Alasan</label>
                        <textarea id="alasan" wire:model="description" rows="3" class="form-textarea"
                                  placeholder="Tuliskan alasan pengajuan cuti…"></textarea>
                        @error('description') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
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
