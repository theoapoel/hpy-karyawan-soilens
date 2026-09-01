@php
    $periode = \Illuminate\Support\Carbon::parse($slip['start_date'])->translatedFormat('F Y');
@endphp

@extends('layouts.app')

@section('title', 'Slip Gaji '.$periode)
@section('heading', 'Slip Gaji '.$periode)
@section('subheading', $slip['employee_name'] ?? $slip['employee'])

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('salary-slip.index') }}"
           class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M15 18l-6-6 6-6"/>
            </svg>
            Kembali
        </a>

        <a href="{{ route('salary-slip.unduh', $slip['name']) }}" class="btn-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 19h16"/>
            </svg>
            Unduh Slip Gaji
        </a>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <x-card title="Ringkasan" class="lg:col-span-1">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Periode</dt>
                    <dd class="text-dark">{{ $periode }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Tanggal Mulai</dt>
                    <dd class="text-dark">{{ \Illuminate\Support\Carbon::parse($slip['start_date'])->translatedFormat('d M Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Tanggal Selesai</dt>
                    <dd class="text-dark">{{ \Illuminate\Support\Carbon::parse($slip['end_date'])->translatedFormat('d M Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Hari Kerja</dt>
                    <dd class="text-dark">{{ $slip['total_working_days'] ?? '—' }}</dd></div>

                <div class="border-t border-slate-100 pt-3">
                    <div class="flex justify-between text-base">
                        <dt class="font-medium text-slate-600">Gaji Bersih</dt>
                        <dd class="font-semibold text-primary">Rp {{ number_format((float) ($slip['net_pay'] ?? 0), 0, ',', '.') }}</dd>
                    </div>
                </div>
            </dl>
        </x-card>

        <div class="space-y-4 lg:col-span-2">
            <x-card title="Pendapatan">
                @if (empty($slip['earnings']))
                    <p class="text-sm text-slate-400">Tidak ada komponen pendapatan.</p>
                @else
                    <table class="min-w-full text-sm">
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($slip['earnings'] as $komponen)
                                <tr>
                                    <td class="py-2 text-slate-600">{{ $komponen['salary_component'] ?? '—' }}</td>
                                    <td class="py-2 text-right text-dark">Rp {{ number_format((float) ($komponen['amount'] ?? 0), 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                            <tr class="font-semibold">
                                <td class="pt-3 text-dark">Total Pendapatan</td>
                                <td class="pt-3 text-right text-dark">Rp {{ number_format((float) ($slip['gross_pay'] ?? 0), 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                @endif
            </x-card>

            <x-card title="Potongan">
                @if (empty($slip['deductions']))
                    <p class="text-sm text-slate-400">Tidak ada potongan.</p>
                @else
                    <table class="min-w-full text-sm">
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($slip['deductions'] as $komponen)
                                <tr>
                                    <td class="py-2 text-slate-600">{{ $komponen['salary_component'] ?? '—' }}</td>
                                    <td class="py-2 text-right text-dark">Rp {{ number_format((float) ($komponen['amount'] ?? 0), 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                            <tr class="font-semibold">
                                <td class="pt-3 text-dark">Total Potongan</td>
                                <td class="pt-3 text-right text-dark">Rp {{ number_format((float) ($slip['total_deduction'] ?? 0), 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                @endif
            </x-card>
        </div>
    </div>
@endsection
