@php use App\Services\Erp\ModulErpService; @endphp

@extends('layouts.app')

@section('title', $konfig['label'].' '.$dokumen['name'])
@section('heading', $konfig['label'].' — '.$dokumen['name'])
@section('subheading', $konfig['deskripsi'])

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('modul.index', $konfig['slug']) }}" class="text-sm font-medium text-primary hover:underline">
            &larr; Kembali ke daftar {{ $konfig['label'] }}
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @if (! empty($konfig['tampil_docstatus']))
                @php $ds = ModulErpService::docstatus($dokumen['docstatus'] ?? 0); @endphp
                <x-badge :color="$ds['warna']">{{ $ds['label'] }}</x-badge>
            @endif

            @foreach ($konfig['tautan_detail'] ?? [] as $tautan)
                @continue(! Route::has($tautan['route']))
                @continue(! empty($tautan['peran']) && ! in_array(auth()->user()->role, $tautan['peran'], true))
                <a href="{{ route($tautan['route'], array_merge(['nomor' => $dokumen['name']], $tautan['query'] ?? [])) }}"
                   class="btn-outline" @if (! empty($tautan['baru'])) target="_blank" rel="noopener" @endif>{{ $tautan['label'] }}</a>
            @endforeach

            @if (! empty($konfig['aksi_dokumen']) || ! empty($konfig['aksi_metode']) || ! empty($konfig['ubah_peran']))
                @livewire('hr.modul-erp-aksi', ['slug' => $konfig['slug'], 'nomor' => $dokumen['name'], 'dokumen' => $dokumen], key('aksi-'.$dokumen['name']))
            @endif

            @foreach ($konfig['komponen_detail'] ?? [] as $komponen)
                @livewire($komponen, ['nomor' => $dokumen['name'], 'dokumen' => $dokumen], key($komponen.'-'.$dokumen['name']))
            @endforeach
        </div>
    </div>

    @if (session('success'))
        <div class="notice notice-green mb-4">{{ session('success') }}</div>
    @endif

    @if (! empty($konfig['petunjuk_detail']))
        <div class="notice notice-primary mb-4 text-sm">{{ $konfig['petunjuk_detail'] }}</div>
    @endif

    <div class="card card-body">
        <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
            @foreach ($konfig['detail'] ?? [] as $field)
                @php $nilai = $dokumen[$field['field']] ?? null; @endphp
                <div class="{{ in_array($field['tipe'] ?? '', ['html', 'kode'], true) || (is_string($nilai) && mb_strlen($nilai) > 80) ? 'sm:col-span-2' : '' }}">
                    <dt class="text-xs uppercase tracking-wide text-dim">{{ $field['label'] }}</dt>
                    <dd class="mt-1 text-sm text-bright">
                        @include('hr.modul._nilai', ['tipe' => $field['tipe'] ?? 'teks', 'nilai' => $nilai, 'konfig' => $konfig])
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>

    @foreach ($konfig['anak'] ?? [] as $anak)
        @php $baris = $dokumen[$anak['field']] ?? []; @endphp

        <div class="card mt-4 overflow-hidden">
            <div class="flex items-center justify-between border-b border-edge px-5 py-3">
                <h2 class="text-sm font-semibold text-bright">{{ $anak['label'] }}</h2>
                <span class="text-xs text-dim">{{ count($baris) }} baris</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-edge text-sm">
                    <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-dim">
                        <tr>
                            @foreach ($anak['kolom'] as $kolom)
                                <th class="px-5 py-3 font-medium">{{ $kolom['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-edge">
                        @forelse ($baris as $b)
                            <tr class="hover:bg-hover">
                                @foreach ($anak['kolom'] as $kolom)
                                    <td class="px-5 py-3 text-body">
                                        @include('hr.modul._nilai', ['tipe' => $kolom['tipe'] ?? 'teks', 'nilai' => $b[$kolom['field']] ?? null, 'konfig' => $konfig])
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($anak['kolom']) }}" class="px-5 py-8 text-center text-sm text-dim">
                                    Belum ada data.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach

    {{-- Dokumen modul lain yang merujuk ke dokumen ini (mis. slip gaji sebuah Payroll Entry) --}}
    @foreach ($terkait ?? [] as $t)
        @php $konfigLain = $t['konfig']; @endphp
        <div class="card mt-4 overflow-hidden">
            <div class="flex items-center justify-between border-b border-edge px-5 py-3">
                <h2 class="text-sm font-semibold text-bright">{{ $t['label'] }}</h2>
                <span class="text-xs text-dim">{{ $t['total'] }} dokumen</span>
            </div>

            @if ($t['galat'])
                <div class="notice notice-red m-4">{{ $t['galat'] }}</div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-edge text-sm">
                        <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-dim">
                            <tr>
                                @foreach ($konfigLain['kolom'] as $kolom)
                                    <th class="px-5 py-3 font-medium">{{ $kolom['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-edge">
                            @forelse ($t['data'] as $b)
                                <tr class="hover:bg-hover">
                                    @foreach ($konfigLain['kolom'] as $kolom)
                                        <td class="px-5 py-3 {{ $loop->first ? 'font-medium text-bright' : 'text-body' }}">
                                            @if ($loop->first)
                                                <a href="{{ route('modul.show', [$konfigLain['slug'], $b['name']]) }}" class="hover:text-primary hover:underline">
                                                    {{ $b[$kolom['field']] ?? $b['name'] }}
                                                </a>
                                            @else
                                                @include('hr.modul._nilai', ['tipe' => $kolom['tipe'] ?? 'teks', 'nilai' => $b[$kolom['field']] ?? null, 'konfig' => $konfigLain])
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($konfigLain['kolom']) }}" class="px-5 py-8 text-center text-sm text-dim">
                                        Belum ada {{ $t['label'] }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endforeach
@endsection
