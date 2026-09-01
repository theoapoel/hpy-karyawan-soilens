@extends('layouts.app')

@section('title', 'Slip Gaji')
@section('heading', 'Slip Gaji')
@section('subheading', 'Riwayat slip gaji Anda.')

@section('content')
    @if ($galat)
        <div class="card card-body text-sm text-red-700">{{ $galat }}</div>
    @elseif (! auth()->user()->punyaDataKaryawan())
        <x-card>
            <p class="py-10 text-center text-sm text-slate-500">
                Akun Anda belum tertaut dengan data karyawan di ERP HPY.
            </p>
        </x-card>
    @elseif (empty($daftar))
        <x-card>
            <div class="flex flex-col items-center gap-2 py-14 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h6M6 3h12v18l-3-2-3 2-3-2-3 2z"/>
                    </svg>
                </span>
                <p class="text-sm font-medium text-dark">Belum ada slip gaji</p>
                <p class="max-w-sm text-sm text-slate-500">
                    Slip gaji akan muncul di sini setelah proses penggajian dijalankan pada ERP HPY.
                </p>
            </div>
        </x-card>
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Periode</th>
                            <th class="px-5 py-3 font-medium">Nomor</th>
                            <th class="px-5 py-3 text-right font-medium">Pendapatan</th>
                            <th class="px-5 py-3 text-right font-medium">Potongan</th>
                            <th class="px-5 py-3 text-right font-medium">Gaji Bersih</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($daftar as $baris)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-dark">
                                    {{ \Illuminate\Support\Carbon::parse($baris['start_date'])->translatedFormat('F Y') }}
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-400">{{ $baris['name'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600">
                                    Rp {{ number_format((float) ($baris['gross_pay'] ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-right text-slate-600">
                                    Rp {{ number_format((float) ($baris['total_deduction'] ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-dark">
                                    Rp {{ number_format((float) ($baris['net_pay'] ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('salary-slip.show', $baris['name']) }}"
                                       class="text-sm font-medium text-primary hover:underline">Rincian</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
