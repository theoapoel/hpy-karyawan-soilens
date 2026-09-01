<div wire:init="muat">

    {{-- Penyaring --}}
    <div class="card card-body mb-4">
        <div class="grid gap-3 md:grid-cols-4">
            <div class="md:col-span-2">
                <label class="form-label" for="cari">Cari nama karyawan</label>
                <input id="cari" type="search" wire:model.live.debounce.500ms="cari"
                       placeholder="Ketik nama karyawan…" class="form-input">
            </div>

            <div>
                <label class="form-label" for="status">Status</label>
                <select id="status" wire:model.live="status" class="form-select">
                    <option value="">Semua status</option>
                    <option value="Active">Aktif</option>
                    <option value="Inactive">Tidak Aktif</option>
                    <option value="Suspended">Ditangguhkan</option>
                    <option value="Left">Keluar</option>
                </select>
            </div>

            <div>
                <label class="form-label" for="departemen">Departemen</label>
                <select id="departemen" wire:model.live="department" class="form-select">
                    <option value="">Semua departemen</option>
                    @foreach ($daftarDepartemen as $item)
                        <option value="{{ $item }}">{{ $item }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <div class="w-full md:w-64">
                <label class="form-label" for="jabatan">Jabatan</label>
                <select id="jabatan" wire:model.live="designation" class="form-select">
                    <option value="">Semua jabatan</option>
                    @foreach ($daftarJabatan as $item)
                        <option value="{{ $item }}">{{ $item }}</option>
                    @endforeach
                </select>
            </div>

            <button type="button" wire:click="bersihkanFilter" class="btn-outline mt-6">
                Bersihkan penyaring
            </button>
        </div>
    </div>

    {{-- Tabel --}}
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
            <p class="text-sm text-slate-500">
                @if ($siap)
                    Menampilkan <strong class="text-dark">{{ count($data) }}</strong> dari
                    <strong class="text-dark">{{ number_format($total, 0, ',', '.') }}</strong> karyawan
                @else
                    Memuat data karyawan…
                @endif
            </p>
            <span wire:loading class="text-xs text-primary">Memuat…</span>
        </div>

        @if ($galat)
            <div class="px-5 py-6 text-sm text-red-700">{{ $galat }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Karyawan</th>
                            <th class="px-5 py-3 font-medium">Departemen</th>
                            <th class="px-5 py-3 font-medium">Jabatan</th>
                            <th class="px-5 py-3 font-medium">Bergabung</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($data as $baris)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">
                                            {{ strtoupper(mb_substr($baris['employee_name'] ?? '?', 0, 2)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-dark">{{ $baris['employee_name'] ?? '-' }}</p>
                                            <p class="truncate text-xs text-slate-400">{{ $baris['name'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris['department'] ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris['designation'] ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $baris['date_of_joining'] ? \Illuminate\Support\Carbon::parse($baris['date_of_joining'])->translatedFormat('d M Y') : '-' }}
                                </td>
                                <td class="px-5 py-3">
                                    <x-badge :color="($baris['status'] ?? '') === 'Active' ? 'success' : 'slate'">
                                        {{ ['Active' => 'Aktif', 'Left' => 'Keluar', 'Inactive' => 'Tidak Aktif', 'Suspended' => 'Ditangguhkan'][$baris['status'] ?? ''] ?? ($baris['status'] ?? '-') }}
                                    </x-badge>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('employees.show', $baris['name']) }}"
                                       class="text-sm font-medium text-primary hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-400">
                                    {{ $siap ? 'Tidak ada karyawan yang cocok dengan penyaring.' : 'Memuat…' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Navigasi halaman --}}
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
        @endif
    </div>
</div>
