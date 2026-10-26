<div wire:init="muat">

    {{-- Penyaring (satu baris, label lewat placeholder/aria) --}}
    @php $adaFilter = $cari !== '' || $status !== 'Active' || $department !== '' || $designation !== '' || $employment_type !== ''; @endphp
    <div class="mb-3 flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.500ms="cari" aria-label="Cari nama karyawan"
               placeholder="Cari nama karyawan…" class="form-input w-full sm:w-64">

        <select wire:model.live="status" aria-label="Status" class="form-select w-auto">
            <option value="">Semua status</option>
            <option value="Active">Aktif</option>
            <option value="Inactive">Tidak Aktif</option>
            <option value="Suspended">Ditangguhkan</option>
            <option value="Left">Keluar</option>
        </select>

        <select wire:model.live="department" aria-label="Departemen" class="form-select w-auto max-w-[14rem]" @disabled(! $daftarDepartemen)>
            <option value="">Semua departemen</option>
            @foreach ($daftarDepartemen as $item)
                <option value="{{ $item }}">{{ $item }}</option>
            @endforeach
        </select>

        <select wire:model.live="designation" aria-label="Jabatan" class="form-select w-auto max-w-[14rem]" @disabled(! $daftarJabatan)>
            <option value="">Semua jabatan</option>
            @foreach ($daftarJabatan as $item)
                <option value="{{ $item }}">{{ $item }}</option>
            @endforeach
        </select>

        <select wire:model.live="employment_type" aria-label="Jenis kepegawaian" class="form-select w-auto max-w-[14rem]" @disabled(! $daftarJenisKepegawaian)>
            <option value="">Semua jenis kepegawaian</option>
            @foreach ($daftarJenisKepegawaian as $item)
                <option value="{{ $item }}">{{ $item }}</option>
            @endforeach
        </select>

        @if ($adaFilter)
            <button type="button" wire:click="bersihkanFilter" class="btn-ghost text-sm">
                &times; Bersihkan
            </button>
        @endif
    </div>

    {{-- Tabel --}}
    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-edge px-5 py-3">
            <p class="text-sm text-dim">
                @if ($siap)
                    Menampilkan <strong class="text-bright">{{ count($data) }}</strong> dari
                    <strong class="text-bright">{{ number_format($total, 0, ',', '.') }}</strong> karyawan
                @else
                    <x-spinner label="Memuat data karyawan…" />
                @endif
            </p>
            <span wire:loading class="text-xs text-primary"><x-spinner size="sm" label="Memuat…" /></span>
        </div>

        @if ($galat)
            <div class="px-5 py-6 text-sm text-danger">{{ $galat }}</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-edge text-sm">
                    <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-dim">
                        <tr>
                            <th class="px-5 py-3 font-medium">Karyawan</th>
                            <th class="px-5 py-3 font-medium">Departemen</th>
                            <th class="px-5 py-3 font-medium">Jabatan</th>
                            <th class="px-5 py-3 font-medium">Bergabung</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-edge">
                        @forelse ($data as $baris)
                            <tr class="hover:bg-hover">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">
                                            {{ strtoupper(mb_substr($baris['employee_name'] ?? '?', 0, 2)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-bright">{{ $baris['employee_name'] ?? '-' }}</p>
                                            <p class="truncate text-xs text-dim">{{ $baris['name'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-body">{{ $baris['department'] ?? '-' }}</td>
                                <td class="px-5 py-3 text-body">{{ $baris['designation'] ?? '-' }}</td>
                                <td class="px-5 py-3 text-body">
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
                                <td colspan="6" class="px-5 py-12 text-center text-sm text-dim">
                                    @if ($siap) Tidak ada karyawan yang cocok dengan penyaring. @else <x-spinner label="Memuat…" /> @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Navigasi halaman --}}
            @if ($this->totalHalaman > 1)
                <div class="flex items-center justify-between border-t border-edge px-5 py-3">
                    <p class="text-xs text-dim">Halaman {{ $halaman }} dari {{ $this->totalHalaman }}</p>
                    <div class="flex gap-2">
                        <button type="button" wire:click="keHalaman({{ $halaman - 1 }})" @disabled($halaman <= 1)
                                class="btn-ghost btn-sm">Sebelumnya</button>
                        <button type="button" wire:click="keHalaman({{ $halaman + 1 }})" @disabled($halaman >= $this->totalHalaman)
                                class="btn-ghost btn-sm">Berikutnya</button>
                    </div>
                </div>
            @endif
        @endif
    </div>
</div>
