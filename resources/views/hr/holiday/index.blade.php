@extends('layouts.app')

@section('title', 'Hari Libur')
@section('heading', 'Hari Libur')
@section('subheading', 'Daftar hari libur perusahaan tahun '.$tahun.'.')

@section('content')
    <nav class="mb-4 flex flex-wrap items-center gap-2" aria-label="Pilih tahun">
        @foreach (range(now()->year - 2, now()->year + 1) as $t)
            <a href="{{ route('holiday.index', ['tahun' => $t]) }}"
               class="{{ $t === $tahun ? 'btn-primary' : 'btn-ghost' }} btn-sm num"
               @if ($t === $tahun) aria-current="page" @endif>
                {{ $t }}
            </a>
        @endforeach
    </nav>

    @if ($galat)
        <div class="notice notice-red" role="alert">{{ $galat }}</div>
    @elseif (empty($daftar))
        <x-card>
            <div class="flex flex-col items-center gap-2 py-14 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-hover text-dim" aria-hidden="true">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 3v4M16 3v4M3 9h18M4 5h16v16H4z"/>
                    </svg>
                </span>
                <p class="text-sm font-medium text-bright">Belum ada hari libur</p>
                <p class="max-w-sm text-sm text-dim">Belum ada hari libur yang terdaftar untuk tahun {{ $tahun }}.</p>
            </div>
        </x-card>
    @else
        @php
            $perBulan = collect($daftar)->groupBy(fn ($h) => \Illuminate\Support\Carbon::parse($h['tanggal'])->format('m'));
        @endphp

        <div class="m-stagger grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($perBulan as $bulan => $isi)
                <x-card :title="\Illuminate\Support\Carbon::createFromFormat('m', $bulan)->translatedFormat('F')">
                    <ul class="space-y-3">
                        @foreach ($isi as $libur)
                            @php
                                $tanggal = \Illuminate\Support\Carbon::parse($libur['tanggal']);
                                $mendatang = $tanggal->isFuture() || $tanggal->isToday();
                            @endphp
                            <li class="flex gap-3">
                                <span class="num flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-lg text-xs font-semibold {{ $mendatang ? 'bg-danger/10 text-danger' : 'bg-hover text-dim' }}"
                                      aria-hidden="true">
                                    <span class="text-base leading-none">{{ $tanggal->format('d') }}</span>
                                    <span class="mt-0.5 font-sans leading-none">{{ $tanggal->translatedFormat('D') }}</span>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-bright">{{ $libur['keterangan'] }}</p>
                                    <p class="text-xs text-dim">{{ $tanggal->translatedFormat('l, d F Y') }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
