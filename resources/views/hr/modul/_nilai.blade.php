{{-- Format satu nilai sel sesuai tipenya. Variabel: $tipe, $nilai, $konfig --}}
@php use App\Services\Erp\ModulErpService; use Illuminate\Support\Carbon; @endphp

@switch($tipe ?? 'teks')
    @case('tanggal')
        {{ filled($nilai) ? Carbon::parse($nilai)->translatedFormat('d M Y') : '—' }}
        @break

    @case('waktu')
        {{ filled($nilai) ? Carbon::parse($nilai)->translatedFormat('d M Y H:i') : '—' }}
        @break

    @case('uang')
        {{ filled($nilai) ? 'Rp '.number_format((float) $nilai, 0, ',', '.') : '—' }}
        @break

    @case('angka')
        {{ filled($nilai) ? rtrim(rtrim(number_format((float) $nilai, 2, ',', '.'), '0'), ',') : '—' }}
        @break

    @case('centang')
        @if (! empty($nilai))
            <span class="text-emerald-600">✓ Ya</span>
        @else
            <span class="text-slate-400">—</span>
        @endif
        @break

    @case('status')
        <x-badge :color="ModulErpService::warnaStatus($konfig, $nilai)">
            {{ ModulErpService::labelStatus($konfig, $nilai) }}
        </x-badge>
        @break

    @case('html')
        <div class="prose prose-sm max-w-none text-slate-700">{!! strip_tags((string) $nilai, '<p><br><b><strong><i><em><ul><ol><li><h1><h2><h3><h4><table><tr><td><th><thead><tbody>') !!}</div>
        @break

    @default
        <span class="whitespace-pre-line">{{ filled($nilai) ? $nilai : '—' }}</span>
@endswitch
