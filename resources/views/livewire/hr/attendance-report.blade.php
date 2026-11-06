@php
    use App\Services\Erp\LaporanKehadiranService as Laporan;
    use Illuminate\Support\Carbon;

    $pengguna = auth()->user();
    $hr = $pengguna->bolehLihatSemua();
    $laporan = $this->laporan;          // null selama memuat atau bila galat
    $galat = $this->galat;              // dibaca setelah $this->laporan agar galat dari penyusunan ikut terbaca
    $rekap = $laporan['rekap'] ?? null;
    $hari = $laporan['hari'] ?? [];
    $pembanding = $laporan ? $this->pembanding : null;
    $namaBulan = $this->labelPeriode(); // "Agustus 2026" atau rentang tanggal, mis. "26 Jul – 25 Agu 2026"
    $sebulanPenuh = $this->sebulanPenuh();
    $lintasBulan = $laporan['lintas_bulan'] ?? false;
    $jumlahBaris = $laporan ? count($this->barisTersaring) : 0;
    $barisHalaman = $laporan ? $this->barisHalaman : [];
    $jenisCuti = $laporan['jenis_cuti'] ?? [];

    $angka = fn ($n, $d = 0) => number_format((float) $n, $d, ',', '.');
    $selisih = ($rekap && $pembanding && $rekap['persen'] !== null && $pembanding['rekap']['persen'] !== null)
        ? round($rekap['persen'] - $pembanding['rekap']['persen'], 1)
        : null;

    $ikonUrut = function (string $kolom) use ($urut, $arah) {
        if ($urut !== $kolom) {
            return '';
        }

        return $arah === 'asc' ? '↑' : '↓';
    };
@endphp

<div wire:init="muat" id="laporan-kehadiran" class="space-y-4" x-data="laporanKehadiran()"
     @cetak-siap.window="setTimeout(() => window.print(), 350)">

    {{-- Kepala cetak: hanya tampil di kertas --}}
    <div class="cetak-tampil hidden">
        <h1 class="text-lg font-semibold text-bright">Laporan Kehadiran {{ $namaBulan }}</h1>
        <p class="text-xs text-dim">
            {{ $pengguna->company ?: config('app.name') }}
            @if ($laporan && $laporan['filter']['department']) &middot; Departemen {{ $laporan['filter']['department'] }} @endif
            @if ($laporan && ($laporan['filter']['sumber'] ?? null)) &middot; {{ Laporan::SUMBER[$laporan['filter']['sumber']] }} @endif
            @if ($laporan && $laporan['filter']['employee'] && $barisHalaman) &middot; {{ $barisHalaman[0]['nama'] }} @endif
            &middot; Dicetak {{ now()->translatedFormat('d F Y H:i') }}
        </p>
    </div>

    {{-- Baris penyaring: satu baris untuk seluruh isi di bawahnya --}}
    <div class="card card-body cetak-sembunyi">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex items-end gap-1.5">
                <button type="button" wire:click="bulanSebelumnya" class="icon-btn border border-edge" aria-label="Bulan sebelumnya" title="Bulan sebelumnya">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M15 18l-6-6 6-6"/></svg>
                </button>
                <div>
                    <label class="form-label" for="lk-bulan">Bulan</label>
                    <select id="lk-bulan" wire:model.live="bulan" class="form-select w-36">
                        @foreach (range(1, 12) as $b)
                            <option value="{{ $b }}">{{ Carbon::create(2000, $b, 1)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="lk-tahun">Tahun</label>
                    <select id="lk-tahun" wire:model.live="tahun" class="form-select w-24">
                        @foreach (range(now()->year - 5, now()->year + 1) as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" wire:click="bulanBerikutnya" class="icon-btn border border-edge" aria-label="Bulan berikutnya" title="Bulan berikutnya">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 6l6 6-6 6"/></svg>
                </button>
                <button type="button" wire:click="bulanIni" class="btn-ghost">Bulan ini</button>
            </div>

            {{-- Rentang tanggal: memilih bulan mengisinya dengan sebulan penuh --}}
            <div class="flex items-end gap-1.5">
                <div>
                    <label class="form-label" for="lk-dari">Dari</label>
                    <input id="lk-dari" type="date" wire:model.live="dari" class="form-input w-40" min="2000-01-01" max="2100-12-31">
                </div>
                <div>
                    <label class="form-label" for="lk-sampai">Sampai</label>
                    <input id="lk-sampai" type="date" wire:model.live="sampai" class="form-input w-40" min="2000-01-01" max="2100-12-31"
                           title="Rentang paling lama {{ $this::maksHariRentang() }} hari">
                </div>
            </div>

            @if ($hr && $daftarDepartemen)
                <div class="w-full sm:w-48">
                    <label class="form-label" for="lk-departemen">Departemen</label>
                    <select id="lk-departemen" wire:model.live="department" class="form-select" @disabled($employee !== '')>
                        <option value="">Semua departemen</option>
                        @foreach ($daftarDepartemen as $d)
                            <option value="{{ $d }}">{{ $d }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full sm:w-60">
                    <label class="form-label" for="lk-karyawan">Karyawan</label>
                    <select id="lk-karyawan" wire:model.live="employee" class="form-select">
                        <option value="">Semua karyawan</option>
                        @foreach ($daftarKaryawan as $k)
                            <option value="{{ $k['id'] }}">{{ $k['nama'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full sm:w-52">
                    <label class="form-label" for="lk-cari">Cari</label>
                    <input id="lk-cari" type="search" wire:model.live.debounce.400ms="cari" class="form-input" placeholder="Nama, ID, departemen…">
                </div>
            @endif

            <div class="w-full sm:w-52">
                <label class="form-label" for="lk-sumber">Sumber absensi</label>
                <select id="lk-sumber" wire:model.live="sumber" class="form-select">
                    @foreach (Laporan::SUMBER as $nilai => $label)
                        <option value="{{ $nilai }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="ml-auto flex flex-wrap items-end gap-2">
                <div class="inline-flex rounded-lg border border-edge bg-surface-2 p-0.5" role="tablist" aria-label="Tampilan laporan">
                    <button type="button" role="tab" wire:click="ubahTampilan('matriks')" aria-selected="{{ $tampilan === 'matriks' ? 'true' : 'false' }}"
                            class="rounded-md px-3 py-1.5 text-xs font-medium transition {{ $tampilan === 'matriks' ? 'bg-surface text-bright shadow-sm' : 'text-dim hover:text-bright' }}">
                        Matriks
                    </button>
                    <button type="button" role="tab" wire:click="ubahTampilan('ringkasan')" aria-selected="{{ $tampilan === 'ringkasan' ? 'true' : 'false' }}"
                            class="rounded-md px-3 py-1.5 text-xs font-medium transition {{ $tampilan === 'ringkasan' ? 'bg-surface text-bright shadow-sm' : 'text-dim hover:text-bright' }}">
                        Ringkasan
                    </button>
                </div>

                <button type="button" wire:click="segarkan" class="icon-btn border border-edge" title="Baca ulang dari ERP HPY" aria-label="Segarkan data">
                    <svg class="h-4 w-4" wire:loading.class="animate-spin" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M21 12a9 9 0 11-2.64-6.36M21 3v6h-6"/>
                    </svg>
                </button>

                @if ($laporan)
                    <a href="{{ route('laporan-kehadiran.excel', $this->parameterUnduh()) }}" class="btn-ghost" title="Unduh laporan lengkap dalam format Excel">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v3h16v-3"/></svg>
                        Excel
                    </a>
                    <button type="button" wire:click="cetak" class="btn-ghost" title="Cetak atau simpan sebagai PDF">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v7H6z"/></svg>
                        Cetak
                    </button>
                @endif
            </div>
        </div>

        @if (! $sebulanPenuh || $catatanRentang)
            <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-dim">
                @if (! $sebulanPenuh)
                    <span>Rentang tanggal: <strong class="text-bright">{{ $namaBulan }}</strong></span>
                    <button type="button" wire:click="bulanPenuh" class="link">Tampilkan sebulan penuh</button>
                @endif
                @if ($catatanRentang)
                    <span class="text-warning-ink" role="status">{{ $catatanRentang }}</span>
                @endif
            </div>
        @endif

        @if ($hr && ($cari !== '' || $employee !== '' || $department !== '' || $urut !== 'nama'))
            <div class="mt-3 flex items-center gap-3 text-xs text-dim">
                <span>Penyaring aktif.</span>
                <button type="button" wire:click="bersihkan" class="link">Bersihkan</button>
            </div>
        @endif
    </div>

    @if ($galat)
        <div class="notice notice-red" role="alert">{{ $galat }}</div>
    @elseif (! $siap || ! $laporan)
        {{-- Kerangka pemuatan awal --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6" aria-hidden="true">
            @for ($i = 0; $i < 6; $i++)
                <div class="card card-body h-24 animate-pulse"></div>
            @endfor
        </div>
        <div class="card card-body flex h-64 items-center justify-center text-sm text-dim">Menyusun laporan {{ $namaBulan }}…</div>
    @else
        <div class="space-y-4 transition-opacity" wire:loading.class="opacity-60">

            {{-- Ubin angka --}}
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-6">
                <div class="card card-body card-glow sm:col-span-2 xl:col-span-2">
                    <p class="text-xs font-medium uppercase tracking-wide text-dim">Tingkat kehadiran</p>
                    <p class="mt-1 text-4xl font-semibold text-bright">
                        {{ $rekap['persen'] === null ? '–' : $angka($rekap['persen'], 1).'%' }}
                    </p>
                    <p class="mt-1 text-xs text-dim">
                        {{ $angka($rekap['hari_hadir'], 1) }} dari {{ $angka($rekap['hari_kerja']) }} hari kerja efektif
                        @if ($selisih !== null)
                            &middot;
                            <span class="{{ $selisih > 0 ? 'text-success' : ($selisih < 0 ? 'text-danger' : 'text-dim') }}">
                                {{ $selisih > 0 ? '▲' : ($selisih < 0 ? '▼' : '=') }} {{ $angka(abs($selisih), 1) }} poin
                            </span>
                            vs {{ $pembanding['periode'] }}
                        @endif
                    </p>
                </div>

                @php
                    $ubin = [
                        ['label' => 'Hadir', 'nilai' => $rekap['hadir'] + $rekap['wfh'], 'ket' => ($rekap['wfh'] ? 'termasuk '.$angka($rekap['wfh']).' WFH' : ($rekap['setengah'] ? $angka($rekap['setengah']).' setengah hari' : 'hari kerja')), 'titik' => 'bg-success'],
                        ['label' => 'Cuti', 'nilai' => $rekap['cuti'], 'ket' => $jenisCuti ? implode(', ', array_slice($jenisCuti, 0, 2)) : 'hari', 'titik' => 'bg-primary'],
                        ['label' => 'Tidak hadir', 'nilai' => $rekap['absen'], 'ket' => $rekap['karyawan_absen'].' karyawan', 'titik' => 'bg-danger'],
                        ['label' => 'Terlambat', 'nilai' => $rekap['terlambat'], 'ket' => $rekap['pulang_awal'] ? $angka($rekap['pulang_awal']).' pulang awal' : $rekap['karyawan_terlambat'].' karyawan', 'titik' => 'bg-warning'],
                    ];
                @endphp
                @foreach ($ubin as $u)
                    <div class="card card-body">
                        <p class="flex items-center gap-1.5 text-xs font-medium uppercase tracking-wide text-dim">
                            <span class="h-2 w-2 rounded-full {{ $u['titik'] }}"></span>{{ $u['label'] }}
                        </p>
                        <p class="mt-1 text-2xl font-semibold text-bright">{{ $angka($u['nilai']) }}</p>
                        <p class="mt-0.5 truncate text-xs text-dim">{{ $u['ket'] }}</p>
                    </div>
                @endforeach
            </div>

            @if ($rekap['belum'] > 0)
                <div class="notice notice-amber flex flex-wrap items-center justify-between gap-2">
                    <span><strong>{{ $angka($rekap['belum']) }}</strong> hari kerja belum memiliki catatan kehadiran di ERP HPY (ditandai “–” pada matriks).</span>
                    @if ($hr && Route::has('import-absensi.index'))
                        <a href="{{ route('import-absensi.index') }}" class="link">Import absensi</a>
                    @endif
                </div>
            @endif

            {{-- Grafik harian (hanya bila lebih dari satu karyawan) --}}
            @if (count($this->grafik) && count($laporan['baris']) > 1)
                <div class="card">
                    <div class="flex items-center justify-between border-b border-edge px-5 py-3">
                        <div>
                            <h2 class="text-sm font-semibold text-bright">Kehadiran per hari</h2>
                            <p class="text-xs text-dim">Jumlah karyawan menurut status, {{ $namaBulan }}</p>
                        </div>
                        <p class="text-xs text-dim">{{ $angka($rekap['karyawan']) }} karyawan</p>
                    </div>
                    <div class="card-body">
                        <div wire:ignore wire:key="grafik-{{ md5(json_encode($this->grafik)) }}"
                             class="h-60" x-data="grafikHarian(@js($this->grafik))" x-init="gambar()">
                            <canvas x-ref="kanvas" role="img"
                                    aria-label="Grafik batang bertumpuk jumlah karyawan per hari menurut status kehadiran. Angka yang sama tersedia pada baris total di bawah matriks."></canvas>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Tabel utama --}}
            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-edge px-5 py-3">
                    <p class="text-sm text-dim">
                        <strong class="text-bright">{{ $angka($jumlahBaris) }}</strong> karyawan
                        @if ($jumlahBaris !== count($laporan['baris'])) dari {{ $angka(count($laporan['baris'])) }} @endif
                        &middot; {{ $namaBulan }}
                        @if ($laporan['filter']['department']) &middot; {{ $laporan['filter']['department'] }} @endif
                    </p>
                    <div class="flex items-center gap-3 text-xs text-dim">
                        <span wire:loading><x-spinner size="sm" label="Memuat…" /></span>
                        <span class="hidden sm:inline">Data ERP HPY per {{ $laporan['dibuat'] }}</span>
                    </div>
                </div>

                @if (! $barisHalaman)
                    <div class="px-5 py-12 text-center text-sm text-dim">
                        {{ $cari !== '' ? 'Tidak ada karyawan yang cocok dengan kata kunci.' : 'Tidak ada karyawan pada lingkup ini.' }}
                    </div>
                @elseif ($tampilan === 'matriks')
                    <div class="matriks-wadah overflow-auto" @mouseover="tunjuk($event)" @mouseleave="sembunyikan()" @focusin="tunjuk($event)" @focusout="sembunyikan()">
                        <table class="matriks">
                            <thead>
                                <tr>
                                    <th class="kolom-nama sudut" rowspan="2" scope="col">Karyawan</th>
                                    @foreach ($hari as $h)
                                        <th scope="col" class="hari {{ $h['akhir_pekan'] ? 'akhir-pekan' : '' }} {{ $h['libur'] ? 'libur' : '' }} {{ $h['hari_ini'] ? 'hari-ini' : '' }}"
                                            title="{{ Carbon::parse($h['tanggal'])->translatedFormat('l, d F Y') }}{{ $h['libur'] ? ' — '.$h['libur'] : '' }}">
                                            {{ $h['label'] ?? $h['hari'] }}
                                        </th>
                                    @endforeach
                                    <th class="total" rowspan="2" scope="col" title="Hadir (termasuk WFH dan setengah hari)">Hadir</th>
                                    <th class="total" rowspan="2" scope="col">Cuti</th>
                                    <th class="total" rowspan="2" scope="col" title="Tidak hadir">Absen</th>
                                    <th class="total" rowspan="2" scope="col" title="Hari kerja tanpa catatan">Belum</th>
                                    <th class="total" rowspan="2" scope="col" title="Jumlah terlambat masuk">Tlmbt</th>
                                    <th class="total" rowspan="2" scope="col" title="Total jam kerja tercatat">Jam</th>
                                    <th class="total" rowspan="2" scope="col" title="Persentase kehadiran">%</th>
                                </tr>
                                <tr>
                                    @foreach ($hari as $h)
                                        <th scope="col" class="hari singkat {{ $h['akhir_pekan'] ? 'akhir-pekan' : '' }} {{ $h['libur'] ? 'libur' : '' }} {{ $h['hari_ini'] ? 'hari-ini' : '' }}">{{ $h['singkat'] }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($barisHalaman as $b)
                                    <tr wire:key="baris-{{ $b['id'] }}">
                                        <th scope="row" class="kolom-nama">
                                            <button type="button" wire:click="pilihKaryawan('{{ $b['id'] }}')" class="nama-tombol" title="Lihat rincian harian">
                                                <span class="avatar h-7 w-7 text-[10px]">{{ strtoupper(mb_substr($b['nama'], 0, 2)) }}</span>
                                                <span class="min-w-0">
                                                    <span class="block truncate font-medium text-bright">{{ $b['nama'] }}</span>
                                                    <span class="block truncate text-[11px] text-dim">{{ $b['id'] }}@if ($b['departemen']) &middot; {{ $b['departemen'] }}@endif</span>
                                                </span>
                                            </button>
                                        </th>
                                        @foreach ($hari as $h)
                                            @php
                                                $sel = $b['sel'][$h['tanggal']];
                                                $info = [
                                                    'nama' => $b['nama'],
                                                    'tanggal' => Carbon::parse($h['tanggal'])->translatedFormat('l, d F Y'),
                                                    'status' => Laporan::label($sel['status']),
                                                    'masuk' => $sel['masuk'],
                                                    'pulang' => $sel['pulang'],
                                                    'jam' => $sel['jam'] > 0 ? $angka($sel['jam'], 1).' jam' : null,
                                                    'terlambat' => $sel['terlambat'],
                                                    'pulang_awal' => $sel['pulang_awal'],
                                                    'cuti' => $sel['jenis_cuti'],
                                                    'shift' => $sel['shift'],
                                                    'sumber' => $sel['sumber'] ?? null,
                                                    'keterangan' => $sel['keterangan'],
                                                ];
                                            @endphp
                                            <td class="sel {{ Laporan::kelasSel($sel['status']) }} {{ $h['hari_ini'] ? 'hari-ini' : '' }}"
                                                @if ($sel['status']) tabindex="0" data-info="{{ json_encode($info, JSON_UNESCAPED_UNICODE) }}" @endif>
                                                {{ $sel['kode'] }}
                                                @if ($sel['terlambat'])<span class="tanda tanda-terlambat" aria-hidden="true"></span>@endif
                                                @if ($sel['pulang_awal'])<span class="tanda tanda-awal" aria-hidden="true"></span>@endif
                                                @if (($sel['sumber'] ?? null) === 'Mesin Fingerprint')<span class="tanda tanda-mesin" aria-hidden="true"></span>@endif
                                            </td>
                                        @endforeach
                                        <td class="total num">{{ $angka($b['total']['hadir'] + $b['total']['wfh'] + 0.5 * $b['total']['setengah'], ($b['total']['setengah'] % 2) ? 1 : 0) }}</td>
                                        <td class="total num">{{ $b['total']['cuti'] ?: '' }}</td>
                                        <td class="total num {{ $b['total']['absen'] ? 'text-danger' : '' }}">{{ $b['total']['absen'] ?: '' }}</td>
                                        <td class="total num {{ $b['total']['belum'] ? 'text-warning-ink' : '' }}">{{ $b['total']['belum'] ?: '' }}</td>
                                        <td class="total num {{ $b['total']['terlambat'] ? 'text-warning-ink' : '' }}">{{ $b['total']['terlambat'] ?: '' }}</td>
                                        <td class="total num">{{ $b['total']['jam'] > 0 ? $angka($b['total']['jam'], 1) : '' }}</td>
                                        <td class="total num font-semibold {{ $b['total']['persen'] !== null && $b['total']['persen'] < 80 ? 'text-danger' : 'text-bright' }}">
                                            {{ $b['total']['persen'] === null ? '–' : $angka($b['total']['persen'], 0) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th scope="row" class="kolom-nama">Hadir per hari</th>
                                    @foreach ($laporan['harian'] as $d)
                                        <td class="sel num {{ $d['akhir_pekan'] ? 'akhir-pekan' : '' }}">{{ ($d['hadir'] + $d['wfh'] + $d['setengah']) ?: '' }}</td>
                                    @endforeach
                                    <td class="total num">{{ $angka($rekap['hadir'] + $rekap['wfh'] + 0.5 * $rekap['setengah'], 0) }}</td>
                                    <td class="total num">{{ $angka($rekap['cuti']) }}</td>
                                    <td class="total num">{{ $angka($rekap['absen']) }}</td>
                                    <td class="total num">{{ $angka($rekap['belum']) }}</td>
                                    <td class="total num">{{ $angka($rekap['terlambat']) }}</td>
                                    <td class="total num">{{ $rekap['jam'] > 0 ? $angka($rekap['jam'], 1) : '' }}</td>
                                    <td class="total num font-semibold text-bright">{{ $rekap['persen'] === null ? '–' : $angka($rekap['persen'], 0) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @else
                    {{-- Tampilan ringkasan --}}
                    <div class="overflow-x-auto">
                        <table class="ringkasan min-w-full text-sm">
                            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-dim">
                                <tr>
                                    <th class="px-5 py-3 font-medium"><button type="button" wire:click="urutkan('nama')" class="urut">Karyawan {{ $ikonUrut('nama') }}</button></th>
                                    <th class="px-3 py-3 font-medium"><button type="button" wire:click="urutkan('departemen')" class="urut">Departemen {{ $ikonUrut('departemen') }}</button></th>
                                    <th class="px-3 py-3 text-right font-medium" title="Hari kerja efektif">Hari kerja</th>
                                    <th class="px-3 py-3 text-right font-medium"><button type="button" wire:click="urutkan('hadir')" class="urut">Hadir {{ $ikonUrut('hadir') }}</button></th>
                                    <th class="px-3 py-3 text-right font-medium">WFH</th>
                                    <th class="px-3 py-3 text-right font-medium">½ Hari</th>
                                    <th class="px-3 py-3 text-right font-medium"><button type="button" wire:click="urutkan('cuti')" class="urut">Cuti {{ $ikonUrut('cuti') }}</button></th>
                                    <th class="px-3 py-3 text-right font-medium"><button type="button" wire:click="urutkan('absen')" class="urut">Absen {{ $ikonUrut('absen') }}</button></th>
                                    <th class="px-3 py-3 text-right font-medium"><button type="button" wire:click="urutkan('belum')" class="urut">Belum {{ $ikonUrut('belum') }}</button></th>
                                    <th class="px-3 py-3 text-right font-medium"><button type="button" wire:click="urutkan('terlambat')" class="urut">Terlambat {{ $ikonUrut('terlambat') }}</button></th>
                                    <th class="px-3 py-3 text-right font-medium">Pulang awal</th>
                                    <th class="px-3 py-3 text-right font-medium"><button type="button" wire:click="urutkan('jam')" class="urut">Jam {{ $ikonUrut('jam') }}</button></th>
                                    @foreach ($jenisCuti as $jc)
                                        <th class="px-3 py-3 text-right font-medium">{{ $jc }}</th>
                                    @endforeach
                                    <th class="px-5 py-3 font-medium"><button type="button" wire:click="urutkan('persen')" class="urut">Kehadiran {{ $ikonUrut('persen') }}</button></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-edge">
                                @foreach ($barisHalaman as $b)
                                    @php $t = $b['total']; @endphp
                                    <tr wire:key="ringkas-{{ $b['id'] }}" class="hover:bg-hover">
                                        <td class="px-5 py-2.5">
                                            <button type="button" wire:click="pilihKaryawan('{{ $b['id'] }}')" class="nama-tombol">
                                                <span class="avatar h-8 w-8 text-xs">{{ strtoupper(mb_substr($b['nama'], 0, 2)) }}</span>
                                                <span class="min-w-0 text-left">
                                                    <span class="block truncate font-medium text-bright">{{ $b['nama'] }}</span>
                                                    <span class="block truncate text-xs text-dim">{{ $b['id'] }}@if ($b['jabatan']) &middot; {{ $b['jabatan'] }}@endif</span>
                                                </span>
                                            </button>
                                        </td>
                                        <td class="px-3 py-2.5 text-body">{{ $b['departemen'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right text-body">{{ $t['hari_kerja'] }}</td>
                                        <td class="num px-3 py-2.5 text-right font-medium text-bright">{{ $t['hadir'] }}</td>
                                        <td class="num px-3 py-2.5 text-right text-body">{{ $t['wfh'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right text-body">{{ $t['setengah'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right text-body">{{ $t['cuti'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right {{ $t['absen'] ? 'font-medium text-danger' : 'text-body' }}">{{ $t['absen'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right {{ $t['belum'] ? 'text-warning-ink' : 'text-body' }}">{{ $t['belum'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right {{ $t['terlambat'] ? 'text-warning-ink' : 'text-body' }}">{{ $t['terlambat'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right text-body">{{ $t['pulang_awal'] ?: '–' }}</td>
                                        <td class="num px-3 py-2.5 text-right text-body">{{ $t['jam'] > 0 ? $angka($t['jam'], 1) : '–' }}</td>
                                        @foreach ($jenisCuti as $jc)
                                            <td class="num px-3 py-2.5 text-right text-body">{{ isset($b['cuti_per_jenis'][$jc]) ? $angka($b['cuti_per_jenis'][$jc], fmod($b['cuti_per_jenis'][$jc], 1) ? 1 : 0) : '–' }}</td>
                                        @endforeach
                                        <td class="px-5 py-2.5">
                                            @if ($t['persen'] === null)
                                                <span class="text-dim">–</span>
                                            @else
                                                <div class="flex items-center gap-2">
                                                    <div class="h-1.5 w-24 overflow-hidden rounded-full bg-hover" aria-hidden="true">
                                                        <div class="h-full rounded-full {{ $t['persen'] >= 95 ? 'bg-success' : ($t['persen'] >= 80 ? 'bg-warning' : 'bg-danger') }}" style="width: {{ min(100, $t['persen']) }}%"></div>
                                                    </div>
                                                    <span class="num w-12 text-right font-medium text-bright">{{ $angka($t['persen'], 0) }}%</span>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-edge bg-surface-2 text-xs font-medium">
                                <tr>
                                    <td class="px-5 py-2.5 text-bright" colspan="2">Total</td>
                                    <td class="num px-3 py-2.5 text-right">{{ $angka($rekap['hari_kerja']) }}</td>
                                    <td class="num px-3 py-2.5 text-right">{{ $angka($rekap['hadir']) }}</td>
                                    <td class="num px-3 py-2.5 text-right">{{ $angka($rekap['wfh']) }}</td>
                                    <td class="num px-3 py-2.5 text-right">{{ $angka($rekap['setengah']) }}</td>
                                    <td class="num px-3 py-2.5 text-right">{{ $angka($rekap['cuti']) }}</td>
                                    <td class="num px-3 py-2.5 text-right">{{ $angka($rekap['absen']) }}</td>
                                    <td class="num px-3 py-2.5 text-right">{{ $angka($rekap['belum']) }}</td>
                                    <td class="num px-3 py-2.5 text-right">{{ $angka($rekap['terlambat']) }}</td>
                                    <td class="num px-3 py-2.5 text-right">{{ $angka($rekap['pulang_awal']) }}</td>
                                    <td class="num px-3 py-2.5 text-right">{{ $angka($rekap['jam'], 1) }}</td>
                                    @foreach ($jenisCuti as $jc)
                                        @php $jumlahJc = collect($laporan['baris'])->sum(fn ($b) => $b['cuti_per_jenis'][$jc] ?? 0); @endphp
                                        <td class="num px-3 py-2.5 text-right">{{ $angka($jumlahJc, fmod($jumlahJc, 1) ? 1 : 0) }}</td>
                                    @endforeach
                                    <td class="px-5 py-2.5 text-bright">{{ $rekap['persen'] === null ? '–' : $angka($rekap['persen'], 1).'%' }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif

                {{-- Navigasi halaman --}}
                @if ($this->totalHalaman > 1 && ! $semuaBaris)
                    <div class="cetak-sembunyi flex items-center justify-between border-t border-edge px-5 py-3">
                        <p class="text-xs text-dim">Halaman {{ $halaman }} dari {{ $this->totalHalaman }} &middot; {{ $this->perHalaman }} karyawan per halaman</p>
                        <div class="flex gap-2">
                            <button type="button" wire:click="keHalaman({{ $halaman - 1 }})" @disabled($halaman <= 1) class="btn-ghost btn-sm">Sebelumnya</button>
                            <button type="button" wire:click="keHalaman({{ $halaman + 1 }})" @disabled($halaman >= $this->totalHalaman) class="btn-ghost btn-sm">Berikutnya</button>
                        </div>
                    </div>
                @endif

                {{-- Keterangan --}}
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-edge px-5 py-3 text-xs text-dim">
                    @foreach (Laporan::URUTAN_LEGENDA as $st)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="sel legenda {{ Laporan::kelasSel($st) }}">{{ Laporan::kode($st) }}</span>
                            {{ Laporan::label($st) }}
                        </span>
                    @endforeach
                    <span class="inline-flex items-center gap-1.5"><span class="sel legenda sel-akhir-pekan"></span> Akhir pekan</span>
                    <span class="inline-flex items-center gap-1.5"><span class="relative inline-block h-3 w-3 rounded border border-edge"><span class="tanda tanda-terlambat"></span></span> Terlambat</span>
                    <span class="inline-flex items-center gap-1.5"><span class="relative inline-block h-3 w-3 rounded border border-edge"><span class="tanda tanda-awal"></span></span> Pulang awal</span>
                    <span class="inline-flex items-center gap-1.5"><span class="relative inline-block h-3 w-3 rounded border border-edge"><span class="tanda tanda-mesin"></span></span> Dari mesin fingerprint</span>
                </div>
            </div>
        </div>

        {{-- Panel rincian karyawan --}}
        @if ($this->rincianTerpilih)
            @php $r = $this->rincianTerpilih; $rt = $r['total']; @endphp
            <div class="cetak-sembunyi fixed inset-0 z-40" role="dialog" aria-modal="true" aria-labelledby="rincian-judul"
                 x-data x-init="$nextTick(() => $refs.tutup?.focus())" @keydown.escape.window="$wire.pilihKaryawan(null)">
                <div class="absolute inset-0 bg-black/40" wire:click="pilihKaryawan(null)"></div>
                <div class="absolute inset-y-0 right-0 flex w-full max-w-xl flex-col bg-surface shadow-2xl">
                    <div class="flex items-start justify-between gap-3 border-b border-edge px-5 py-4">
                        <div class="flex items-center gap-3">
                            <span class="avatar h-10 w-10 text-sm">{{ strtoupper(mb_substr($r['nama'], 0, 2)) }}</span>
                            <div>
                                <h2 id="rincian-judul" class="text-base font-semibold text-bright">{{ $r['nama'] }}</h2>
                                <p class="text-xs text-dim">
                                    {{ $r['id'] }}@if ($r['departemen']) &middot; {{ $r['departemen'] }}@endif @if ($r['jabatan']) &middot; {{ $r['jabatan'] }}@endif
                                    &middot; {{ $namaBulan }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            @if ($hr && Route::has('employees.show'))
                                <a href="{{ route('employees.show', $r['id']) }}" class="btn-ghost btn-sm">Profil</a>
                            @endif
                            <button type="button" x-ref="tutup" wire:click="pilihKaryawan(null)" class="icon-btn" aria-label="Tutup">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-4 gap-2 border-b border-edge px-5 py-3 text-center">
                        <div><p class="text-lg font-semibold text-bright">{{ $rt['persen'] === null ? '–' : $angka($rt['persen'], 0).'%' }}</p><p class="text-[11px] text-dim">Kehadiran</p></div>
                        <div><p class="text-lg font-semibold text-bright">{{ $rt['hadir'] + $rt['wfh'] }}</p><p class="text-[11px] text-dim">Hadir</p></div>
                        <div><p class="text-lg font-semibold text-bright">{{ $rt['cuti'] }}</p><p class="text-[11px] text-dim">Cuti</p></div>
                        <div><p class="text-lg font-semibold {{ $rt['absen'] ? 'text-danger' : 'text-bright' }}">{{ $rt['absen'] }}</p><p class="text-[11px] text-dim">Tidak hadir</p></div>
                    </div>

                    <div class="flex-1 overflow-y-auto">
                        <table class="min-w-full text-sm">
                            <thead class="sticky top-0 bg-surface-2 text-left text-[11px] uppercase tracking-wide text-dim">
                                <tr>
                                    <th class="px-5 py-2 font-medium">Tanggal</th>
                                    <th class="px-3 py-2 font-medium">Status</th>
                                    <th class="px-3 py-2 font-medium">Masuk</th>
                                    <th class="px-3 py-2 font-medium">Pulang</th>
                                    <th class="px-3 py-2 text-right font-medium">Jam</th>
                                    <th class="px-5 py-2 font-medium">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-edge">
                                @foreach ($hari as $h)
                                    @php $sel = $r['sel'][$h['tanggal']]; $kunci = Laporan::STATUS[$sel['status']]['kunci'] ?? null; @endphp
                                    <tr class="{{ in_array($kunci, ['akhir_pekan', 'libur', 'nonaktif'], true) || ! $sel['status'] ? 'text-dim' : '' }} {{ $h['hari_ini'] ? 'bg-primary/5' : '' }}">
                                        <td class="whitespace-nowrap px-5 py-2 {{ $h['akhir_pekan'] ? 'text-dim' : 'text-body' }}">
                                            <span class="num">{{ Carbon::parse($h['tanggal'])->format($lintasBulan ? 'd/m' : 'd') }}</span> <span class="text-xs">{{ $h['singkat'] }}</span>
                                        </td>
                                        <td class="px-3 py-2">
                                            @if ($sel['status'] && ! in_array($kunci, ['akhir_pekan', 'nonaktif'], true))
                                                <span class="sel legenda {{ Laporan::kelasSel($sel['status']) }}">{{ $sel['kode'] }}</span>
                                                <span class="ml-1 text-xs">{{ Laporan::label($sel['status']) }}</span>
                                            @elseif ($kunci === 'akhir_pekan')
                                                <span class="text-xs">Akhir pekan</span>
                                            @elseif ($kunci === 'nonaktif')
                                                <span class="text-xs">Belum / tidak lagi bekerja</span>
                                            @endif
                                        </td>
                                        <td class="num px-3 py-2 text-body">{{ $sel['masuk'] ?: '' }}</td>
                                        <td class="num px-3 py-2 text-body">{{ $sel['pulang'] ?: '' }}</td>
                                        <td class="num px-3 py-2 text-right text-body">{{ $sel['jam'] > 0 ? $angka($sel['jam'], 1) : '' }}</td>
                                        <td class="px-5 py-2 text-xs">
                                            @if ($sel['terlambat']) <span class="pill pill-amber">Terlambat</span> @endif
                                            @if ($sel['pulang_awal']) <span class="pill pill-amber">Pulang awal</span> @endif
                                            @if ($sel['jenis_cuti']) <span class="text-body">{{ $sel['jenis_cuti'] }}</span> @endif
                                            @if ($sel['keterangan']) <span class="text-dim">{{ $sel['keterangan'] }}</span> @endif
                                            @if ($sel['shift']) <span class="text-dim">&middot; {{ $sel['shift'] }}</span> @endif
                                            @if (($sel['sumber'] ?? null) === 'Mesin Fingerprint') <span class="pill pill-mesin" title="Data dari mesin fingerprint">Mesin</span>
                                            @elseif (! empty($sel['sumber'])) <span class="text-dim">&middot; {{ $sel['sumber'] }}</span> @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- Tooltip sel matriks (satu untuk seluruh tabel) --}}
    <div x-ref="tip" x-show="tip.terlihat" x-cloak role="tooltip"
         class="pointer-events-none fixed z-50 w-60 rounded-lg border border-edge bg-surface p-3 text-xs shadow-xl"
         :style="`left:${tip.x}px; top:${tip.y}px`">
        <p class="font-semibold text-bright" x-text="tip.nama"></p>
        <p class="text-dim" x-text="tip.tanggal"></p>
        <p class="mt-1.5 font-medium text-bright" x-text="tip.status"></p>
        <template x-for="(baris, i) in tip.baris" :key="i">
            <div class="mt-1 flex items-center justify-between gap-3">
                <span class="text-dim" x-text="baris[0]"></span>
                <strong class="num text-bright" x-text="baris[1]"></strong>
            </div>
        </template>
        <p class="mt-1.5 text-dim" x-show="tip.catatan" x-text="tip.catatan"></p>
    </div>
</div>

@once
    @push('scripts')
        <style>
            #laporan-kehadiran .matriks-wadah { max-height: 70vh; }
            #laporan-kehadiran .matriks { border-collapse: separate; border-spacing: 0; font-size: 11px; }
            #laporan-kehadiran .matriks th,
            #laporan-kehadiran .matriks td { border-right: 1px solid rgb(var(--c-edge)); border-bottom: 1px solid rgb(var(--c-edge)); }
            #laporan-kehadiran .matriks thead th { position: sticky; top: 0; z-index: 2; background: rgb(var(--c-surface-2)); color: rgb(var(--c-dim)); font-weight: 500; text-align: center; padding: 4px 0; }
            #laporan-kehadiran .matriks thead tr:nth-child(2) th { top: 24px; }
            #laporan-kehadiran .matriks thead th.singkat { font-size: 9px; text-transform: uppercase; letter-spacing: .02em; }
            #laporan-kehadiran .matriks thead th.hari { min-width: 2rem; }
            #laporan-kehadiran .matriks thead th.akhir-pekan { color: rgb(var(--c-edge-2)); }
            #laporan-kehadiran .matriks thead th.libur { color: rgb(var(--c-danger)); }
            #laporan-kehadiran .matriks thead th.hari-ini { color: rgb(var(--c-primary)); font-weight: 700; }
            #laporan-kehadiran .matriks thead th.total { min-width: 2.75rem; padding: 4px 6px; }
            #laporan-kehadiran .matriks .kolom-nama { position: sticky; left: 0; z-index: 1; min-width: 13rem; max-width: 16rem; background: rgb(var(--c-surface)); text-align: left; font-weight: 500; padding: 0 12px; }
            #laporan-kehadiran .matriks thead .kolom-nama.sudut { z-index: 3; background: rgb(var(--c-surface-2)); }
            #laporan-kehadiran .matriks tfoot .kolom-nama { background: rgb(var(--c-surface-2)); color: rgb(var(--c-dim)); }
            #laporan-kehadiran .matriks tfoot td { background: rgb(var(--c-surface-2)); color: rgb(var(--c-dim)); }
            #laporan-kehadiran .matriks tbody tr:hover .kolom-nama { background: rgb(var(--c-surface-2)); }
            #laporan-kehadiran .nama-tombol { display: flex; align-items: center; gap: 8px; width: 100%; padding: 4px 0; text-align: left; border-radius: 6px; }
            #laporan-kehadiran .nama-tombol:hover span.font-medium { color: rgb(var(--c-primary)); }
            #laporan-kehadiran .sel { position: relative; width: 2rem; min-width: 2rem; height: 2rem; text-align: center; font-weight: 600; color: rgb(var(--c-body)); }
            #laporan-kehadiran .sel:focus-visible { outline: 2px solid rgb(var(--c-primary)); outline-offset: -2px; }
            #laporan-kehadiran .sel.hari-ini { box-shadow: inset 0 0 0 1px rgb(var(--c-primary) / .35); }
            #laporan-kehadiran .sel.legenda { display: inline-flex; align-items: center; justify-content: center; width: 1.5rem; min-width: 1.5rem; height: 1.25rem; border-radius: 4px; font-size: 10px; }
            #laporan-kehadiran .sel-hadir { background: rgb(var(--c-success) / .14); color: rgb(var(--c-success)); }
            #laporan-kehadiran .sel-wfh { background: rgb(132 48 206 / .12); color: #8430ce; }
            html.dark #laporan-kehadiran .sel-wfh { background: rgb(197 138 249 / .16); color: #c58af9; }
            #laporan-kehadiran .sel-setengah { background: rgb(var(--c-warning) / .16); color: rgb(var(--c-warning-ink)); }
            #laporan-kehadiran .sel-cuti { background: rgb(var(--c-primary) / .12); color: rgb(var(--c-primary)); }
            #laporan-kehadiran .sel-absen { background: rgb(var(--c-danger) / .13); color: rgb(var(--c-danger)); }
            #laporan-kehadiran .sel-libur { background: rgb(var(--c-hover) / var(--a-hover)); color: rgb(var(--c-dim)); font-weight: 500; }
            #laporan-kehadiran .sel-akhir-pekan { background: rgb(var(--c-surface-2)); color: rgb(var(--c-dim)); }
            #laporan-kehadiran .sel-belum { color: rgb(var(--c-edge-2)); font-weight: 400; }
            #laporan-kehadiran .sel-nonaktif { background: repeating-linear-gradient(135deg, transparent 0 5px, rgb(var(--c-hover) / .07) 5px 7px); }
            #laporan-kehadiran .sel-kosong { color: transparent; }
            #laporan-kehadiran .tanda { position: absolute; right: 3px; width: 5px; height: 5px; border-radius: 9999px; }
            #laporan-kehadiran .tanda-terlambat { top: 3px; background: rgb(var(--c-warning)); }
            #laporan-kehadiran .tanda-awal { bottom: 3px; background: rgb(var(--c-danger)); }
            #laporan-kehadiran .tanda-mesin { left: 3px; bottom: 3px; right: auto; width: 4px; height: 4px; border-radius: 1px; background: rgb(var(--c-primary)); }
            #laporan-kehadiran .pill-mesin { color: rgb(var(--c-primary)); background: rgb(var(--c-primary) / .12); }
            #laporan-kehadiran .urut { display: inline-flex; align-items: center; gap: 2px; text-transform: inherit; letter-spacing: inherit; }
            #laporan-kehadiran .urut:hover { color: rgb(var(--c-bright)); }

            @media print {
                @page { size: A4 landscape; margin: 10mm; }
                aside, header, footer, .cetak-sembunyi { display: none !important; }
                .lg\:pl-64 { padding-left: 0 !important; }
                main { padding: 0 !important; }
                .cetak-tampil { display: block !important; margin-bottom: 8px; }
                #laporan-kehadiran .card { box-shadow: none; border-color: #ccc; break-inside: avoid; }
                #laporan-kehadiran .matriks-wadah { max-height: none; overflow: visible; }
                #laporan-kehadiran .matriks thead th, #laporan-kehadiran .matriks .kolom-nama { position: static; }
                #laporan-kehadiran .sel, #laporan-kehadiran .tanda, #laporan-kehadiran .matriks thead th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                #laporan-kehadiran .h-60 { height: 180px; }
            }
        </style>
        <script>
            /** Tooltip sel matriks; isi dibaca dari atribut data-info (JSON) dan dipasang lewat x-text. */
            function laporanKehadiran() {
                return {
                    tip: { terlihat: false, x: 0, y: 0, nama: '', tanggal: '', status: '', baris: [], catatan: '' },
                    tunjuk(event) {
                        const sel = event.target.closest('[data-info]');
                        if (! sel) { this.sembunyikan(); return; }

                        let info;
                        try { info = JSON.parse(sel.dataset.info); } catch (e) { return; }

                        const baris = [];
                        if (info.masuk) baris.push(['Masuk', info.masuk]);
                        if (info.pulang) baris.push(['Pulang', info.pulang]);
                        if (info.jam) baris.push(['Jam kerja', info.jam]);
                        if (info.cuti) baris.push(['Jenis cuti', info.cuti]);
                        if (info.shift) baris.push(['Shift', info.shift]);
                        if (info.sumber) baris.push(['Sumber', info.sumber]);

                        const catatan = [];
                        if (info.terlambat) catatan.push('Terlambat masuk');
                        if (info.pulang_awal) catatan.push('Pulang lebih awal');
                        if (info.keterangan) catatan.push(info.keterangan);

                        const kotak = sel.getBoundingClientRect();
                        const lebar = 240, tinggi = 140;
                        let x = kotak.right + 8, y = kotak.top - 4;
                        if (x + lebar > window.innerWidth - 8) x = kotak.left - lebar - 8;
                        if (x < 8) x = 8;
                        if (y + tinggi > window.innerHeight - 8) y = window.innerHeight - tinggi - 8;

                        this.tip = { terlihat: true, x, y, nama: info.nama, tanggal: info.tanggal, status: info.status, baris, catatan: catatan.join(' · ') };
                    },
                    sembunyikan() { this.tip.terlihat = false; },
                };
            }

            /**
             * Grafik batang bertumpuk kehadiran per hari.
             * Warna seri tetap per status (bukan per urutan) dan sudah divalidasi
             * untuk buta warna pada tema terang maupun gelap.
             */
            function grafikHarian(data) {
                const PALET = {
                    terang: { hadir: '#188038', wfh: '#8430ce', setengah: '#e37400', cuti: '#1a73e8', absen: '#d93025' },
                    gelap: { hadir: '#1e8e3e', wfh: '#9334e6', setengah: '#d56e0c', cuti: '#1a73e8', absen: '#d93025' },
                };
                const SERI = [
                    ['hadir', 'Hadir'], ['wfh', 'Kerja dari rumah'], ['setengah', 'Setengah hari'], ['cuti', 'Cuti'], ['absen', 'Tidak hadir'],
                ];

                return {
                    chart: null,
                    warna() {
                        const gelap = document.documentElement.classList.contains('dark');
                        const token = typeof window.hpyChartColors === 'function' ? window.hpyChartColors() : {};
                        return {
                            seri: gelap ? PALET.gelap : PALET.terang,
                            dim: token.dim || (gelap ? '#85858e' : '#5f6368'),
                            body: token.body || (gelap ? '#a1a1aa' : '#3c4043'),
                            surface: token.surface || (gelap ? '#131316' : '#ffffff'),
                            line: token.line || (gelap ? 'rgba(255,255,255,.08)' : 'rgba(60,64,67,.16)'),
                        };
                    },
                    dataset() {
                        const w = this.warna();
                        return SERI
                            .filter(([kunci]) => data.some((d) => d[kunci] > 0))
                            .map(([kunci, label]) => ({
                                label,
                                data: data.map((d) => d[kunci]),
                                backgroundColor: w.seri[kunci],
                                borderColor: w.surface,
                                borderWidth: { top: 2, right: 0, bottom: 0, left: 0 }, // celah 2 px warna permukaan antar segmen
                                borderSkipped: false,
                                maxBarThickness: 24,
                                categoryPercentage: 0.7,
                            }));
                    },
                    gambar() {
                        if (typeof Chart === 'undefined') return;
                        const w = this.warna();
                        const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                        this.chart = new Chart(this.$refs.kanvas, {
                            type: 'bar',
                            data: { labels: data.map((d) => d.label), datasets: this.dataset() },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                animation: kurangiGerak ? false : { duration: 350, easing: 'easeOutQuart' },
                                interaction: { mode: 'index', intersect: false },
                                scales: {
                                    x: {
                                        stacked: true,
                                        grid: { display: false },
                                        ticks: { color: (ctx) => (data[ctx.index]?.akhir_pekan ? w.dim : w.body), font: { size: 10 } },
                                    },
                                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0, color: w.dim }, grid: { color: w.line }, border: { display: false } },
                                },
                                plugins: {
                                    legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'rect', color: w.body } },
                                    tooltip: {
                                        callbacks: {
                                            title: (item) => {
                                                const d = data[item[0].dataIndex];
                                                return `${d.singkat}, ${d.label}` + (d.akhir_pekan ? ' (akhir pekan)' : '');
                                            },
                                            footer: (item) => 'Total ' + item.reduce((s, i) => s + i.parsed.y, 0) + ' karyawan',
                                        },
                                    },
                                },
                            },
                        });

                        this._tema = () => this.segarkan();
                        window.addEventListener('theme-changed', this._tema);
                    },
                    segarkan() {
                        if (! this.chart) return;
                        const w = this.warna();
                        this.chart.data.datasets = this.dataset();
                        this.chart.options.scales.y.grid.color = w.line;
                        this.chart.options.scales.y.ticks.color = w.dim;
                        this.chart.options.plugins.legend.labels.color = w.body;
                        this.chart.update();
                    },
                    destroy() {
                        if (this._tema) window.removeEventListener('theme-changed', this._tema);
                        this.chart?.destroy();
                    },
                };
            }
        </script>
    @endpush
@endonce
