<div class="space-y-6">

    {{-- Ringkasan data tersimpan --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Karyawan Mesin</p>
            <p class="mt-1 text-2xl font-semibold text-dark">{{ number_format($totalKaryawan, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Log Tap</p>
            <p class="mt-1 text-2xl font-semibold text-dark">{{ number_format($totalLog, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Rekap Harian</p>
            <p class="mt-1 text-2xl font-semibold text-dark">{{ number_format($totalRekap, 0, ',', '.') }}</p>
        </div>
    </div>

    <form wire:submit="import" class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <div class="space-y-5">
            @if ($galat)
                <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ $galat }}</div>
            @endif

            @if ($hasil)
                <div class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200">
                    <p class="font-medium">Import selesai:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        @isset($hasil['users'])
                            <li>{{ $hasil['users'] }} karyawan diimport/diperbarui.</li>
                        @endisset
                        @isset($hasil['log_baru'])
                            <li>{{ $hasil['log_baru'] }} log tap baru, {{ $hasil['log_duplikat'] }} duplikat dilewati,
                                {{ $hasil['log_tidak_valid'] }} baris tidak valid.</li>
                            <li>{{ $hasil['rekap'] }} baris rekap harian diperbarui.</li>
                        @endisset
                    </ul>
                </div>
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="file-users">File Users (USERINFO)</label>
                    <input id="file-users" type="file" wire:model="fileUsers" accept=".xlsx,.xls"
                           class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-dark hover:file:bg-slate-200">
                    <p class="mt-1 text-xs text-slate-400">Kolom minimal: USERID, Badgenumber, Name.</p>
                    @error('fileUsers') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="fileUsers" class="mt-1 text-xs text-slate-500">Mengunggah…</div>
                </div>

                <div>
                    <label class="form-label" for="file-checkinout">File Checkin-Out (CHECKINOUT)</label>
                    <input id="file-checkinout" type="file" wire:model="fileCheckinout" accept=".xlsx,.xls"
                           class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-dark hover:file:bg-slate-200">
                    <p class="mt-1 text-xs text-slate-400">Kolom minimal: USERID, CHECKTIME.</p>
                    @error('fileCheckinout') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="fileCheckinout" class="mt-1 text-xs text-slate-500">Mengunggah…</div>
                </div>
            </div>

            {{-- Preview isi file sebelum import --}}
            @foreach ([['Preview File Users', $previewUsers], ['Preview File Checkin-Out', $previewCheckinout]] as [$judul, $preview])
                @if ($preview)
                    <div class="rounded-lg ring-1 ring-slate-200">
                        <div class="flex items-center justify-between border-b border-slate-200 px-4 py-2.5">
                            <p class="text-sm font-medium text-dark">{{ $judul }}</p>
                            <span class="text-xs text-slate-500">
                                {{ number_format($preview['total'], 0, ',', '.') }} baris total,
                                ditampilkan {{ count($preview['rows']) }} pertama
                            </span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="bg-slate-50 text-left text-xs text-slate-500">
                                        @foreach ($preview['kolom'] as $kolom)
                                            <th class="px-4 py-2 font-medium">{{ $kolom }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($preview['rows'] as $row)
                                        <tr>
                                            @foreach ($preview['kolom'] as $kolom)
                                                <td class="px-4 py-2 text-slate-600">{{ $row[$kolom] ?? '—' }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            @endforeach

            <div class="rounded-lg bg-slate-50 px-4 py-3 text-xs text-slate-500">
                Boleh mengunggah salah satu file saja. Import file yang sama dua kali aman — data duplikat
                otomatis dilewati. Rekap harian dihitung ulang: tap pertama per hari = jam masuk,
                tap terakhir = jam pulang.
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary disabled:cursor-not-allowed disabled:opacity-50"
                        wire:loading.attr="disabled" wire:target="import,fileUsers,fileCheckinout"
                        @disabled(! $previewUsers && ! $previewCheckinout)>
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M12 16V4m0 0l-4 4m4-4l4 4M4 20h16"/>
                    </svg>
                    <span wire:loading.remove wire:target="import">Import Sekarang</span>
                    <span wire:loading wire:target="import">Memproses…</span>
                </button>
            </div>
        </div>
    </form>
</div>
