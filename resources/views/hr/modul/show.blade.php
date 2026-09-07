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
            <div class="border-b border-edge px-5 py-3">
                <h2 class="text-sm font-semibold text-bright">{{ $anak['label'] }}</h2>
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
@endsection
