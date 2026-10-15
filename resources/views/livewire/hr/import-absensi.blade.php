<div class="space-y-6">

    @if ($galat)
        <div class="notice notice-red">{{ $galat }}</div>
    @endif

    {{-- ================================================================
     | LANGKAH 1 · Karyawan mesin (dari Employee ERP)
     |================================================================ --}}
    @php($langkah1Beres = $totalKaryawan > 0 && $totalBelumDipetakanAktif === 0)
    <div class="card">
        <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-sm font-semibold {{ $langkah1Beres ? 'bg-success/15 text-success' : 'bg-primary/15 text-primary' }}">1</span>
                <div>
                    <p class="text-sm font-semibold text-bright">Karyawan mesin</p>
                    <p class="mt-0.5 text-xs text-dim">
                        Daftar PIN mesin diambil dari Employee ERP yang punya <em>ID Mesin Absensi</em>.
                        Karyawan baru cukup diisi ID mesinnya di ERP, lalu klik Sinkron dari ERP.
                    </p>
                    <p class="mt-2 text-xs">
                        <span class="font-medium text-bright">{{ number_format($totalKaryawan, 0, ',', '.') }}</span> <span class="text-dim">PIN terdaftar</span>
                        <span class="mx-1 text-edge-2">·</span>
                        <span class="font-medium {{ $totalBelumDipetakanAktif ? 'text-warning-ink' : 'text-bright' }}">{{ number_format($totalBelumDipetakanAktif, 0, ',', '.') }}</span>
                        <span class="text-dim">belum dipetakan ke Employee</span>
                        @if ($langkah1Beres)
                            <span class="mx-1 text-edge-2">·</span><span class="text-success">siap</span>
                        @endif
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="btn-primary" wire:click="pratinjauSinkron" wire:loading.attr="disabled" wire:target="pratinjauSinkron,sinkronDariErp">
                    <span wire:loading.remove wire:target="pratinjauSinkron">Sinkron dari ERP</span>
                    <span wire:loading wire:target="pratinjauSinkron">Membaca ERP…</span>
                </button>
                <button type="button" class="btn-ghost" wire:click="$toggle('tampilkanPemetaan')">
                    {{ $tampilkanPemetaan ? 'Tutup daftar' : 'Lihat daftar' }}
                </button>
            </div>
        </div>

        {{-- Pratinjau sinkron --}}
        @if ($pratinjauSinkron)
            @php($ubah = collect($pratinjauSinkron)->filter(fn ($b) => $b['aksi'] !== 'sama'))
            <div class="border-t border-edge">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                    <p class="text-xs text-body">
                        {{ count($pratinjauSinkron) }} Employee ERP punya ID Mesin Absensi.
                        @if ($ubah->isEmpty())
                            Tabel lokal sudah sama, tidak ada yang perlu diubah.
                        @else
                            <span class="font-medium text-bright">{{ $ubah->count() }}</span> akan mengubah tabel lokal. Tidak ada yang ditulis ke ERP.
                        @endif
                    </p>
                    <div class="flex gap-2">
                        <button type="button" class="btn-ghost" wire:click="batalPratinjau">{{ $ubah->isEmpty() ? 'Tutup' : 'Batal' }}</button>
                        @if ($ubah->isNotEmpty())
                            <button type="button" class="btn-primary" wire:click="sinkronDariErp" wire:loading.attr="disabled" wire:target="sinkronDariErp">
                                <span wire:loading.remove wire:target="sinkronDariErp">Ya, sinkronkan</span>
                                <span wire:loading wire:target="sinkronDariErp">Menyinkronkan…</span>
                            </button>
                        @endif
                    </div>
                </div>
                @if ($ubah->isNotEmpty())
                    <div class="max-h-80 overflow-auto border-t border-edge">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-surface-2 text-left text-xs text-dim">
                                    <th class="px-4 py-2 font-medium">PIN</th>
                                    <th class="px-4 py-2 font-medium">Employee ERP</th>
                                    <th class="px-4 py-2 font-medium">Nama</th>
                                    <th class="px-4 py-2 font-medium">Status</th>
                                    <th class="px-4 py-2 font-medium">Perubahan lokal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-edge">
                                @foreach ($ubah as $b)
                                    <tr>
                                        <td class="num px-4 py-1.5 text-body">{{ $b['pin'] }}</td>
                                        <td class="px-4 py-1.5 text-xs text-dim">{{ $b['employee'] }}</td>
                                        <td class="px-4 py-1.5 text-bright">{{ $b['nama'] }}</td>
                                        <td class="px-4 py-1.5 text-xs text-dim">{{ $b['status'] }}</td>
                                        <td class="px-4 py-1.5 text-xs {{ str_starts_with($b['aksi'], 'bentrok') ? 'text-danger' : 'text-body' }}">{{ $b['aksi'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        {{-- Hasil sinkron / pemetaan otomatis --}}
        @if ($hasilPeta)
            <div class="border-t border-edge px-5 py-3 text-xs">
                @if (isset($hasilPeta['sinkron']))
                    <p class="text-body">Sinkron selesai: {{ $hasilPeta['sinkron']['baru'] }} PIN baru, {{ $hasilPeta['sinkron']['diperbarui'] }} diperbarui.</p>
                @else
                    <p class="text-body">{{ $hasilPeta['dipetakan'] }} PIN dipetakan otomatis.</p>
                @endif
                @if (! empty($hasilPeta['ragu']))
                    <p class="mt-1 text-dim">Lebih dari satu kandidat, pilih manual di daftar:</p>
                    <ul class="mt-1 list-inside list-disc text-dim">
                        @foreach ($hasilPeta['ragu'] as $r)
                            <li><span class="text-body">{{ $r['pin'] }} · {{ $r['nama'] }}</span> → {{ implode(', ', $r['kandidat']) }}</li>
                        @endforeach
                    </ul>
                @endif
                @if (! empty($hasilPeta['gagal']))
                    <p class="mt-1 text-danger">Perlu perhatian:</p>
                    <ul class="mt-1 list-inside list-disc text-dim">
                        @foreach ($hasilPeta['gagal'] as $g)
                            <li><span class="text-body">{{ $g['pin'] }} · {{ $g['nama'] }}</span>: {{ $g['pesan'] }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        {{-- Daftar PIN + pemetaan manual (dibuka bila diminta atau bila ada yang belum dipetakan) --}}
        @if ($tampilkanPemetaan || $totalBelumDipetakanAktif > 0)
            <div class="border-t border-edge">
                <div class="flex flex-wrap items-center justify-between gap-3 bg-surface-2 px-5 py-2.5">
                    <p class="text-xs text-dim">
                        @if ($totalBelumDipetakanAktif > 0)
                            PIN di bawah muncul di log mesin tetapi belum punya Employee. Pilih Employee-nya, atau isi ID Mesin Absensi di ERP lalu sinkron ulang.
                            Rekap PIN yang belum dipetakan tidak akan dikirim ke ERP.
                        @else
                            Semua PIN sudah terpetakan. Pilihan di kolom Employee ditulis balik ke ERP (ID Mesin Absensi).
                        @endif
                    </p>
                    <div class="flex items-center gap-3">
                        <label class="flex items-center gap-2 text-xs text-dim">
                            <input type="checkbox" wire:model.live="hanyaBelum" class="form-check"> Hanya belum dipetakan
                        </label>
                        @if ($totalBelumDipetakanAktif > 0)
                            <button type="button" class="btn-ghost" wire:click="petakanOtomatis" wire:loading.attr="disabled" wire:target="petakanOtomatis" title="Cocokkan berdasarkan nama">
                                <span wire:loading.remove wire:target="petakanOtomatis">Cocokkan nama</span>
                                <span wire:loading wire:target="petakanOtomatis">Mencocokkan…</span>
                            </button>
                        @endif
                    </div>
                </div>

                @if ($karyawanMesin->isEmpty())
                    <p class="px-5 py-8 text-center text-sm text-dim">
                        {{ $hanyaBelum ? 'Semua karyawan mesin sudah dipetakan.' : 'Belum ada karyawan mesin. Klik Sinkron dari ERP.' }}
                    </p>
                @else
                    <div class="max-h-96 overflow-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-surface-2 text-left text-xs text-dim">
                                    <th class="px-4 py-2 font-medium">PIN</th>
                                    <th class="px-4 py-2 font-medium">Nama</th>
                                    <th class="px-4 py-2 text-right font-medium">Log</th>
                                    <th class="px-4 py-2 font-medium" style="min-width: 18rem">Employee ERP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-edge">
                                @foreach ($karyawanMesin as $k)
                                    <tr wire:key="peta-{{ $k->id }}" class="{{ $k->aktif ? '' : 'opacity-60' }}">
                                        <td class="num px-4 py-2 text-body">{{ $k->machine_userid }}</td>
                                        <td class="px-4 py-2 font-medium text-bright">
                                            {{ $k->name }}
                                            @unless ($k->aktif) <span class="pill-amber ml-1">nonaktif</span> @endunless
                                        </td>
                                        <td class="num px-4 py-2 text-right text-dim">{{ number_format($k->logs_count, 0, ',', '.') }}</td>
                                        <td class="px-4 py-2">
                                            <select wire:model.live="peta.{{ $k->id }}" class="form-select w-full text-sm"
                                                    wire:loading.attr="disabled" wire:target="peta.{{ $k->id }}">
                                                <option value="">— belum dipetakan —</option>
                                                @foreach ($employeeErp as $e)
                                                    <option value="{{ $e['name'] }}">
                                                        {{ $e['employee_name'] }} ({{ $e['name'] }}){{ $e['status'] !== 'Active' ? ' · '.$e['status'] : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- ================================================================
     | LANGKAH 2 · Unggah log tap mesin
     |================================================================ --}}
    <form wire:submit="import" class="card">
        <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/15 text-sm font-semibold text-primary">2</span>
                <div>
                    <p class="text-sm font-semibold text-bright">Unggah log tap mesin</p>
                    <p class="mt-0.5 text-xs text-dim">
                        File <code>*_attlog.dat</code> dari USB mesin, atau Excel CHECKINOUT. Tap yang sudah pernah diunggah otomatis dilewati,
                        lalu rekap harian dihitung: tap pertama = masuk, tap terakhir = pulang.
                    </p>
                    <p class="mt-2 text-xs">
                        <span class="font-medium text-bright">{{ number_format($totalLog, 0, ',', '.') }}</span> <span class="text-dim">tap tersimpan</span>
                        <span class="mx-1 text-edge-2">·</span>
                        <span class="font-medium text-bright">{{ number_format($totalRekap, 0, ',', '.') }}</span> <span class="text-dim">hari-karyawan</span>
                        @if ($tapTerakhir)
                            <span class="mx-1 text-edge-2">·</span><span class="text-dim">tap terakhir {{ $tapTerakhir }}</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <div class="space-y-4 border-t border-edge px-5 py-4">
            @if ($hasil)
                <div class="notice notice-green">
                    <p class="font-medium">Unggah selesai.</p>
                    <p class="mt-1">
                        {{ $hasil['log_baru'] }} tap baru, {{ $hasil['log_duplikat'] }} sudah ada sebelumnya, {{ $hasil['log_tidak_valid'] }} baris tidak valid.
                        {{ $hasil['rekap'] }} hari-karyawan dihitung ulang.
                    </p>
                    <p class="mt-1">
                        @if ($kirim['belum'] > 0)
                            Lanjut ke langkah 3: ada <span class="font-medium">{{ $kirim['belum'] }}</span> rekap siap dikirim ke ERP.
                        @elseif ($hasil['log_baru'] === 0)
                            Tidak ada tap baru di file ini; ERP sudah berisi data yang sama.
                        @else
                            Tidak ada rekap baru untuk dikirim.
                        @endif
                    </p>
                </div>
            @endif

            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-64 flex-1">
                    <label class="form-label" for="file-checkinout">Pilih file</label>
                    <input id="file-checkinout" type="file" wire:model="fileCheckinout" accept=".xlsx,.xls,.dat,.txt" class="form-file">
                    @error('fileCheckinout') <p class="form-error">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="fileCheckinout" class="mt-1 text-xs text-dim">Membaca file…</div>
                </div>
                <button type="submit" class="btn-primary disabled:cursor-not-allowed disabled:opacity-50"
                        wire:loading.attr="disabled" wire:target="import,fileCheckinout"
                        @disabled(! $previewCheckinout)>
                    <span wire:loading.remove wire:target="import">Unggah{{ $previewCheckinout ? ' '.number_format($previewCheckinout['total'], 0, ',', '.').' tap' : '' }}</span>
                    <span wire:loading wire:target="import">Memproses…</span>
                </button>
            </div>

            @if ($previewCheckinout)
                <div class="rounded-lg ring-1 ring-edge">
                    <div class="flex items-center justify-between border-b border-edge px-4 py-2">
                        <p class="text-xs font-medium text-bright">Isi file</p>
                        <span class="text-xs text-dim">{{ number_format($previewCheckinout['total'], 0, ',', '.') }} baris, ditampilkan {{ count($previewCheckinout['rows']) }} pertama</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-surface-2 text-left text-xs text-dim">
                                    @foreach ($previewCheckinout['kolom'] as $kolom)
                                        <th class="px-4 py-1.5 font-medium">{{ $kolom }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-edge">
                                @foreach ($previewCheckinout['rows'] as $row)
                                    <tr>
                                        @foreach ($previewCheckinout['kolom'] as $kolom)
                                            <td class="px-4 py-1.5 text-body">{{ $row[$kolom] ?? '—' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </form>

    {{-- ================================================================
     | LANGKAH 3 · Kirim ke ERP
     |================================================================ --}}
    <div class="card">
        <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-sm font-semibold {{ $kirim['belum'] ? 'bg-warning/15 text-warning-ink' : 'bg-success/15 text-success' }}">3</span>
                <div>
                    <p class="text-sm font-semibold text-bright">Kirim ke ERP</p>
                    <p class="mt-0.5 text-xs text-dim">
                        Setiap hari-karyawan dikirim sebagai Absensi masuk/pulang, Employee Checkin, dan Attendance dengan jam masuk dan pulang.
                        Selalu ada pratinjau dulu sebelum apa pun ditulis ke ERP.
                    </p>
                    <p class="mt-2 text-xs">
                        <span class="font-medium {{ $kirim['belum'] ? 'text-warning-ink' : 'text-bright' }}">{{ number_format($kirim['belum'], 0, ',', '.') }}</span> <span class="text-dim">siap dikirim</span>
                        <span class="mx-1 text-edge-2">·</span>
                        <span class="font-medium text-bright">{{ number_format($kirim['terkirim'], 0, ',', '.') }}</span> <span class="text-dim">sudah di ERP</span>
                        @if ($kirim['tanpa_peta'])
                            <span class="mx-1 text-edge-2">·</span>
                            <span class="font-medium text-warning-ink">{{ number_format($kirim['tanpa_peta'], 0, ',', '.') }}</span> <span class="text-dim">ditahan, PIN belum dipetakan (langkah 1)</span>
                        @endif
                    </p>
                </div>
            </div>
            <button type="button" class="btn-primary" wire:click="pratinjauKirim" wire:loading.attr="disabled" wire:target="pratinjauKirim,kirimKeErp">
                <span wire:loading.remove wire:target="pratinjauKirim">Pratinjau kirim</span>
                <span wire:loading wire:target="pratinjauKirim">Menyiapkan…</span>
            </button>
        </div>

        @if ($pratinjauKirim && $pratinjauKirim['total'] === 0)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-edge px-5 py-3">
                <p class="text-xs text-body">Tidak ada rekap baru untuk dikirim. Semua rekap PIN yang terpetakan sudah ada di ERP.</p>
                <button type="button" class="btn-ghost" wire:click="batalPratinjau">Tutup</button>
            </div>
        @elseif ($pratinjauKirim)
            <div class="border-t border-edge">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                    <p class="text-xs text-body">
                        Akan dibuat di ERP: <span class="font-medium text-bright">{{ $pratinjauKirim['attendance_baru'] }}</span> Attendance,
                        <span class="font-medium text-bright">{{ $pratinjauKirim['absensi'] }}</span> Absensi,
                        <span class="font-medium text-bright">{{ $pratinjauKirim['checkin'] }}</span> Employee Checkin.
                        @if ($pratinjauKirim['attendance_ada'])
                            {{ $pratinjauKirim['attendance_ada'] }} tanggal sudah punya Attendance dan dipakai ulang.
                        @endif
                        @if ($pratinjauKirim['dilewati'])
                            {{ $pratinjauKirim['dilewati'] }} dilewati.
                        @endif
                    </p>
                    <div class="flex gap-2">
                        <button type="button" class="btn-ghost" wire:click="batalPratinjau">Batal</button>
                        <button type="button" class="btn-primary" wire:click="kirimKeErp" wire:loading.attr="disabled" wire:target="kirimKeErp">
                            <span wire:loading.remove wire:target="kirimKeErp">Ya, kirim {{ $pratinjauKirim['total'] }} rekap</span>
                            <span wire:loading wire:target="kirimKeErp">Mengirim… (bisa beberapa menit)</span>
                        </button>
                    </div>
                </div>
                <div class="max-h-96 overflow-auto border-t border-edge">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-surface-2 text-left text-xs text-dim">
                                <th class="px-4 py-2 font-medium">PIN</th>
                                <th class="px-4 py-2 font-medium">Nama</th>
                                <th class="px-4 py-2 font-medium">Employee</th>
                                <th class="px-4 py-2 font-medium">Tanggal</th>
                                <th class="px-4 py-2 font-medium">Masuk</th>
                                <th class="px-4 py-2 font-medium">Pulang</th>
                                <th class="px-4 py-2 text-right font-medium">Jam</th>
                                <th class="px-4 py-2 font-medium">Yang dibuat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-edge">
                            @foreach ($pratinjauKirim['baris'] as $b)
                                <tr>
                                    <td class="num px-4 py-1.5 text-body">{{ $b['pin'] }}</td>
                                    <td class="px-4 py-1.5 text-bright">{{ $b['nama'] }}</td>
                                    <td class="px-4 py-1.5 text-xs text-dim">{{ $b['employee'] }}</td>
                                    <td class="num px-4 py-1.5 text-body">{{ $b['tanggal'] }}</td>
                                    <td class="num px-4 py-1.5 text-body">{{ $b['masuk'] ?? '—' }}</td>
                                    <td class="num px-4 py-1.5 text-body">{{ $b['pulang'] ?? '—' }}</td>
                                    <td class="num px-4 py-1.5 text-right text-body">{{ $b['jam'] !== null ? number_format($b['jam'], 2, ',', '.') : '—' }}</td>
                                    <td class="px-4 py-1.5 text-xs text-dim">{{ $b['keterangan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if ($pratinjauKirim['total'] > count($pratinjauKirim['baris']))
                        <p class="px-4 py-2 text-xs text-dim">Ditampilkan {{ count($pratinjauKirim['baris']) }} dari {{ $pratinjauKirim['total'] }} rekap.</p>
                    @endif
                </div>
            </div>
        @endif

        @if ($hasilKirim)
            <div class="border-t border-edge px-5 py-3">
                <div class="notice {{ $hasilKirim['gagal'] ? 'notice-amber' : 'notice-green' }}">
                    <p class="font-medium">Pengiriman selesai.</p>
                    <p class="mt-1">
                        {{ $hasilKirim['dikirim'] }} Attendance baru, {{ $hasilKirim['absensi'] ?? 0 }} Absensi, {{ $hasilKirim['checkin'] ?? 0 }} Employee Checkin dibuat.
                        @if ($hasilKirim['sudah_ada']) {{ $hasilKirim['sudah_ada'] }} tanggal memakai Attendance yang sudah ada. @endif
                        @if ($hasilKirim['dilewati']) {{ $hasilKirim['dilewati'] }} dilewati. @endif
                        @if ($hasilKirim['gagal']) <span class="font-medium">{{ count($hasilKirim['gagal']) }} gagal</span>, klik Pratinjau kirim lagi untuk mengulang yang gagal. @endif
                    </p>
                    @if ($hasilKirim['gagal'])
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($hasilKirim['gagal'] as $g)
                                <li>PIN {{ $g['pin'] }} · {{ $g['tanggal'] }}: {{ $g['pesan'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="mt-1">Hasilnya bisa dilihat di menu <a href="{{ route('laporan-kehadiran.index') }}" class="underline">Laporan Kehadiran</a>.</p>
                </div>
            </div>
        @endif
    </div>
</div>
