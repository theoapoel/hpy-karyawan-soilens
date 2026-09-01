@php
    $user = auth()->user();
@endphp

<header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">

    <div class="flex items-center gap-3">
        <button type="button" @click="sidebarOpen = !sidebarOpen"
                class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                aria-label="Buka menu">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>

        <img src="{{ asset('images/hpykaryawan-transparan.png') }}" alt="HPY Karyawan"
             class="h-8 w-auto lg:hidden">
    </div>

    @if ($user)
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" @click="open = !open"
                    class="flex items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-slate-100">
                @if ($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="" class="h-9 w-9 rounded-full object-cover">
                @else
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary text-sm font-semibold text-white">
                        {{ $user->inisial() }}
                    </span>
                @endif
                <span class="hidden text-left sm:block">
                    <span class="block text-sm font-medium text-dark">{{ $user->namaTampilan() }}</span>
                    <span class="block text-xs text-slate-500">{{ $user->labelPeran() }}</span>
                </span>
                <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M6 9l6 6 6-6"></path>
                </svg>
            </button>

            <div x-show="open" x-transition x-cloak
                 class="absolute right-0 top-12 w-60 rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                <div class="border-b border-slate-100 px-4 py-3">
                    <p class="truncate text-sm font-medium text-dark">{{ $user->namaTampilan() }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                    @if ($user->punyaDataKaryawan())
                        <p class="mt-1 text-xs text-slate-400">
                            {{ $user->employee_id }}@if ($user->designation) &middot; {{ $user->designation }} @endif
                        </p>
                    @else
                        <p class="mt-1 text-xs text-warning">Belum tertaut data karyawan</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-danger hover:bg-slate-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 17l5-5-5-5M21 12H9M12 19H5V5h7"></path>
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    @endif
</header>
