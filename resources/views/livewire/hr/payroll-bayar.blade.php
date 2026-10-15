<div>
    @if ($tampil)
        <button type="button" wire:click="buka" wire:loading.attr="disabled" class="btn-primary"
                @if (! $boleh) disabled title="Ajukan seluruh slip gaji dulu (tombol Ajukan Slip Gaji), lalu muat ulang halaman." @endif>
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18v10H3zM12 9.5a2.5 2.5 0 100 5 2.5 2.5 0 000-5zM6 12h.01M18 12h.01"/>
            </svg>
            <span wire:loading.remove wire:target="buka">Bayarkan</span>
            <span wire:loading wire:target="buka">Memuat…</span>
        </button>
        @if (! $boleh)
            <p class="mt-1 text-xs text-dim">Bayarkan aktif setelah seluruh slip gaji diajukan.</p>
        @endif
    @endif

    @if ($terbuka)
        <div x-motion="scrim" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/40 backdrop-blur-sm p-4 sm:items-center"
             wire:keydown.escape="tutup">
            <div x-motion="modal" role="dialog" aria-modal="true" class="my-8 w-full max-w-2xl rounded-xl border border-edge bg-surface shadow-xl" @click.outside="$wire.tutup()">
                <div class="flex items-center justify-between border-b border-edge px-5 py-4">
                    <h2 class="text-base font-semibold text-bright">Bayarkan Gaji — {{ $nomor }}</h2>
                    <button type="button" wire:click="tutup" class="text-dim hover:text-bright" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="bayar" class="space-y-4 px-5 py-5">
                    @if ($galat)
                        <div class="notice notice-red">{{ $galat }}</div>
                    @endif

                    @if ($jurnal)
                        <div class="notice notice-primary text-sm">
                            Sudah ada jurnal pembayaran untuk Payroll Entry ini:
                            @foreach ($jurnal as $j)
                                <span class="font-medium">{{ $j['name'] }}</span>
                                ({{ \Illuminate\Support\Carbon::parse($j['posting_date'])->translatedFormat('d M Y') }},
                                Rp {{ number_format((float) $j['total_debit'], 0, ',', '.') }},
                                {{ $j['docstatus'] == 1 ? 'terajukan' : 'draf' }}){{ $loop->last ? '.' : ';' }}
                            @endforeach
                        </div>
                    @endif

                    <div class="notice text-sm">
                        Membuat <span class="font-medium">Journal Entry (Bank Entry)</span> yang langsung diajukan di ERP HPY:
                        debit Akun Hutang Gaji, kredit akun kas/bank yang dipilih, sebesar total gaji bersih slip yang sudah diajukan.
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label" for="bayar-akun">Dibayar dari <span class="text-danger">*</span></label>
                            <select id="bayar-akun" wire:model="akun" class="form-select">
                                @foreach ($pilihanAkun as $nama => $label)
                                    <option value="{{ $nama }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('akun') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="form-label" for="bayar-tanggal">Tanggal bayar <span class="text-danger">*</span></label>
                            <input id="bayar-tanggal" type="date" wire:model="tanggal" class="form-input">
                            @error('tanggal') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="form-label" for="bayar-keterangan">Keterangan jurnal</label>
                            <input id="bayar-keterangan" type="text" wire:model="keterangan" class="form-input" maxlength="255">
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-lg border border-edge">
                        <table class="min-w-full divide-y divide-edge text-sm">
                            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-dim">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Karyawan</th>
                                    <th class="px-4 py-2 font-medium">Slip</th>
                                    <th class="px-4 py-2 text-right font-medium">Gaji Bersih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-edge">
                                @forelse ($slip as $s)
                                    <tr>
                                        <td class="px-4 py-2 text-bright">{{ $s['employee_name'] }}</td>
                                        <td class="num px-4 py-2 text-xs text-dim">{{ $s['name'] }}</td>
                                        <td class="num px-4 py-2 text-right">Rp {{ number_format((float) ($s['rounded_total'] ?: $s['net_pay']), 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-4 py-4 text-center text-dim">Belum ada slip gaji yang diajukan.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-surface-2">
                                <tr>
                                    <td colspan="2" class="px-4 py-2 font-semibold text-bright">Total dibayarkan ({{ count($slip) }} karyawan)</td>
                                    <td class="num px-4 py-2 text-right font-semibold text-bright">Rp {{ number_format($total, 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="tutup" class="btn-outline">Batal</button>
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled"
                                wire:confirm="Bayarkan Rp {{ number_format($total, 0, ',', '.') }} dari {{ $akun }}? Jurnal akan langsung diajukan (submit) di ERP HPY."
                                @if (! $slip || $jurnal) disabled @endif>
                            <span wire:loading.remove wire:target="bayar">Bayarkan &amp; Ajukan Jurnal</span>
                            <span wire:loading wire:target="bayar">Memproses…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
