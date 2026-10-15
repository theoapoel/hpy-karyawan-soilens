<div wire:init="muat">
    <x-card title="Belum Absen Masuk"
            subtitle="Hari ini{{ $dimuatPukul ? ' · per pukul '.$dimuatPukul : '' }}">
        <x-slot:actions>
            <button type="button" wire:click="segarkan" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-dim transition-colors hover:text-primary disabled:opacity-50"
                    aria-label="Muat ulang daftar">
                <svg class="h-3.5 w-3.5" wire:loading.class="animate-spin" wire:target="segarkan"
                     fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M21 12a9 9 0 11-2.64-6.36M21 3v6h-6"/>
                </svg>
                Segarkan
            </button>
        </x-slot:actions>

        @if ($galat)
            <div class="flex h-56 items-center justify-center text-sm text-danger" role="alert">{{ $galat }}</div>
        @elseif (! $siap)
            <div class="flex h-56 items-center justify-center text-sm"><x-spinner label="Memuat data…" /></div>
        @elseif ($this->hariLibur)
            <div class="flex h-56 flex-col items-center justify-center gap-1 text-center">
                <p class="text-sm text-dim">Hari ini hari libur.</p>
                <p class="text-xs text-dim">{{ $data['libur'] }} karyawan libur menurut daftar liburnya.</p>
            </div>
        @elseif ($data['daftar'] === [])
            <div class="flex h-56 flex-col items-center justify-center gap-2 text-center">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-success/10 text-success" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M5 13l4 4L19 7"/>
                    </svg>
                </span>
                <p class="text-sm font-medium text-bright">Semua karyawan sudah absen masuk.</p>
                <p class="text-xs text-dim">{{ $data['sudah'] }} hadir · {{ $data['cuti'] }} cuti · {{ $data['libur'] }} libur</p>
            </div>
        @else
            <div class="mb-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-dim">
                <span><strong class="num text-warning-ink">{{ count($data['daftar']) }}</strong> belum absen</span>
                <span aria-hidden="true">&middot;</span>
                <span><span class="num">{{ $data['sudah'] }}</span> sudah hadir</span>
                @if ($data['cuti'] > 0)
                    <span aria-hidden="true">&middot;</span>
                    <span><span class="num">{{ $data['cuti'] }}</span> cuti</span>
                @endif
                @if ($data['libur'] > 0)
                    <span aria-hidden="true">&middot;</span>
                    <span><span class="num">{{ $data['libur'] }}</span> libur</span>
                @endif
            </div>

            <ul class="divide-y divide-edge/60">
                @foreach ($this->daftarTampil as $k)
                    <li class="flex items-center gap-3 py-2 first:pt-0" wire:key="ba-{{ $k['id'] }}">
                        @if ($k['foto'])
                            <img src="{{ str_starts_with($k['foto'], 'http') ? $k['foto'] : rtrim(config('erp.url'), '/').$k['foto'] }}"
                                 alt="" class="h-9 w-9 shrink-0 rounded-full object-cover">
                        @else
                            <span class="avatar h-9 w-9 text-xs">{{ strtoupper(mb_substr($k['nama'], 0, 2)) }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-bright">
                                @if (Route::has('employees.show'))
                                    <a href="{{ route('employees.show', $k['id']) }}" class="hover:text-primary">{{ $k['nama'] }}</a>
                                @else
                                    {{ $k['nama'] }}
                                @endif
                            </p>
                            <p class="truncate text-xs text-dim">
                                {{ $k['id'] }}@if ($k['departemen']) &middot; {{ $k['departemen'] }}@endif @if ($k['jabatan']) &middot; {{ $k['jabatan'] }}@endif
                            </p>
                        </div>
                        <x-badge color="warning">Belum</x-badge>
                    </li>
                @endforeach
            </ul>

            @if (count($data['daftar']) > \App\Livewire\HR\DashboardBelumAbsen::BATAS)
                <button type="button" wire:click="$toggle('semua')"
                        class="mt-3 w-full rounded-lg bg-surface-2 py-2 text-center text-xs font-medium text-dim transition-colors hover:text-primary">
                    {{ $semua ? 'Tampilkan lebih sedikit' : 'Tampilkan semua ('.count($data['daftar']).')' }}
                </button>
            @endif
        @endif
    </x-card>
</div>
