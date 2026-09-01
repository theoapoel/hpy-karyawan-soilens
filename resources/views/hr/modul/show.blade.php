@extends('layouts.app')

@section('title', $konfig['label'].' '.$dokumen['name'])
@section('heading', $konfig['label'].' — '.$dokumen['name'])
@section('subheading', $konfig['deskripsi'])

@section('content')
    <div class="mb-4">
        <a href="{{ route('modul.index', $konfig['slug']) }}" class="text-sm font-medium text-primary hover:underline">
            &larr; Kembali ke daftar {{ $konfig['label'] }}
        </a>
    </div>

    <div class="card card-body">
        <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
            @foreach ($konfig['detail'] ?? [] as $field)
                @php $nilai = $dokumen[$field['field']] ?? null; @endphp
                <div class="{{ in_array($field['tipe'] ?? '', ['html'], true) || (is_string($nilai) && mb_strlen($nilai) > 80) ? 'sm:col-span-2' : '' }}">
                    <dt class="text-xs uppercase tracking-wide text-slate-400">{{ $field['label'] }}</dt>
                    <dd class="mt-1 text-sm text-dark">
                        @include('hr.modul._nilai', ['tipe' => $field['tipe'] ?? 'teks', 'nilai' => $nilai, 'konfig' => $konfig])
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>

    @foreach ($konfig['anak'] ?? [] as $anak)
        @php $baris = $dokumen[$anak['field']] ?? []; @endphp

        <div class="card mt-4 overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-3">
                <h2 class="text-sm font-semibold text-dark">{{ $anak['label'] }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            @foreach ($anak['kolom'] as $kolom)
                                <th class="px-5 py-3 font-medium">{{ $kolom['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($baris as $b)
                            <tr class="hover:bg-slate-50">
                                @foreach ($anak['kolom'] as $kolom)
                                    <td class="px-5 py-3 text-slate-600">
                                        @include('hr.modul._nilai', ['tipe' => $kolom['tipe'] ?? 'teks', 'nilai' => $b[$kolom['field']] ?? null, 'konfig' => $konfig])
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($anak['kolom']) }}" class="px-5 py-8 text-center text-sm text-slate-400">
                                    Belum ada data.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
@endsection
