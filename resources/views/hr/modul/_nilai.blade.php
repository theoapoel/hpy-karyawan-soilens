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
            <span class="inline-flex items-center gap-1 text-success"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>Ya</span>
        @else
            <span class="text-dim">—</span>
        @endif
        @break

    @case('status')
        <x-badge :color="ModulErpService::warnaStatus($konfig, $nilai)">
            {{ ModulErpService::labelStatus($konfig, $nilai) }}
        </x-badge>
        @break

    @case('docstatus')
        @php $ds = ModulErpService::docstatus($nilai); @endphp
        <x-badge :color="$ds['warna']">{{ $ds['label'] }}</x-badge>
        @break

    @case('kode')
        @if (filled($nilai))
            <code class="block whitespace-pre-wrap rounded bg-surface-2 px-2 py-1 font-mono text-xs text-body">{{ $nilai }}</code>
        @else
            —
        @endif
        @break

    @case('persen')
        {{ filled($nilai) ? rtrim(rtrim(number_format((float) $nilai, 2, ',', '.'), '0'), ',').' %' : '—' }}
        @break

    @case('html')
        <div class="prose prose-sm max-w-none text-body">{!! strip_tags((string) $nilai, '<p><br><b><strong><i><em><ul><ol><li><h1><h2><h3><h4><table><tr><td><th><thead><tbody>') !!}</div>
        @break

    @default
        <span class="whitespace-pre-line">{{ filled($nilai) ? $nilai : '—' }}</span>
@endswitch
