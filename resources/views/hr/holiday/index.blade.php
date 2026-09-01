@extends('layouts.app')

@section('title', 'Hari Libur')
@section('heading', 'Hari Libur')
@section('subheading', 'Daftar hari libur perusahaan tahun '.$tahun.'.')

@section('content')
    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach (range(now()->year - 2, now()->year + 1) as $t)
            <a href="{{ route('holiday.index', ['tahun' => $t]) }}"
               class="rounded-lg px-3 py-1.5 text-sm ring-1 transition
                      {{ $t === $tahun ? 'bg-primary text-white ring-primary' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' }}">
                {{ $t }}
            </a>
        @endforeach
    </div>

    @if ($galat)
        <div class="card card-body text-sm text-red-700">{{ $galat }}</div>
    @elseif (empty($daftar))
        <x-card>
            <p class="py-14 text-center text-sm text-slate-500">
                Belum ada hari libur yang terdaftar untuk tahun {{ $tahun }}.
            </p>
        </x-card>
    @else
        @php
            $perBulan = collect($daftar)->groupBy(fn ($h) => \Illuminate\Support\Carbon::parse($h['tanggal'])->format('m'));
        @endphp

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($perBulan as $bulan => $isi)
                <x-card :title="\Illuminate\Support\Carbon::createFromFormat('m', $bulan)->translatedFormat('F')">
                    <ul class="space-y-3">
                        @foreach ($isi as $libur)
                            @php $tanggal = \Illuminate\Support\Carbon::parse($libur['tanggal']); @endphp
                            <li class="flex gap-3">
                                <span @class([
                                        'flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-lg text-xs font-semibold',
                                        'bg-danger/10 text-danger' => $tanggal->isFuture() || $tanggal->isToday(),
                                        'bg-slate-100 text-slate-400' => $tanggal->isPast() && ! $tanggal->isToday(),
                                    ])>
                                    <span class="text-base leading-none">{{ $tanggal->format('d') }}</span>
                                    <span class="mt-0.5 leading-none">{{ $tanggal->translatedFormat('D') }}</span>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-dark">{{ $libur['keterangan'] }}</p>
                                    <p class="text-xs text-slate-400">{{ $tanggal->translatedFormat('l, d F Y') }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
