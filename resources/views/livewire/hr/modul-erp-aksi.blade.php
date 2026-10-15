<div class="flex flex-wrap items-center gap-2">
    @if ($bolehUbah)
        @livewire('hr.modul-erp-form', ['slug' => $slug, 'nomor' => $nomor], key('ubah-'.$slug.'-'.$nomor))
    @endif

    @foreach ($aksiMetode as $aksi)
        <button type="button"
                wire:click="metode('{{ $aksi['metode'] }}')"
                wire:confirm="{{ $aksi['konfirmasi'] ?? ($aksi['label'].' untuk '.$nomor.'?') }}"
                wire:loading.attr="disabled"
                class="{{ $aksi['gaya'] ?? 'btn-secondary' }}">
            <span wire:loading.remove wire:target="metode('{{ $aksi['metode'] }}')">{{ $aksi['label'] }}</span>
            <span wire:loading wire:target="metode('{{ $aksi['metode'] }}')">Memproses…</span>
        </button>
    @endforeach

    @foreach ($aksiDokumen as $kode => $label)
        @php
            $gaya = match ($kode) {
                'ajukan' => 'btn-primary',
                'batalkan' => 'btn-outline text-danger',
                'hapus' => 'btn-ghost text-danger',
            };
            $konfirmasi = match ($kode) {
                'ajukan' => 'Ajukan (submit) '.$nomor.'? Setelah diajukan dokumen tidak dapat diubah, hanya dibatalkan.',
                'batalkan' => 'Batalkan '.$nomor.'? Tindakan ini membalik seluruh dampak dokumen di ERP HPY.',
                'hapus' => 'Hapus '.$nomor.' secara permanen dari ERP HPY?',
            };
        @endphp
        <button type="button"
                wire:click="aksi('{{ $kode }}')"
                wire:confirm="{{ $konfirmasi }}"
                wire:loading.attr="disabled"
                class="{{ $gaya }}">
            <span wire:loading.remove wire:target="aksi('{{ $kode }}')">{{ $label }}</span>
            <span wire:loading wire:target="aksi('{{ $kode }}')">Memproses…</span>
        </button>
    @endforeach
</div>
