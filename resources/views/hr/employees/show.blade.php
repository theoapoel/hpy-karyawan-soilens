@php
    $profilSendiri = $profilSendiri ?? false;
    $nama = $karyawan['employee_name'] ?? $karyawan['name'];

    $dataPribadi = [
        'Jenis Kelamin' => ['Male' => 'Laki-laki', 'Female' => 'Perempuan', 'Other' => 'Lainnya'][$karyawan['gender'] ?? ''] ?? ($karyawan['gender'] ?? null),
        'Tanggal Lahir' => $karyawan['date_of_birth'] ?? null,
        'Status Pernikahan' => $karyawan['marital_status'] ?? null,
        'Golongan Darah' => $karyawan['blood_group'] ?? null,
        'Kewarganegaraan' => $karyawan['salutation'] ?? null,
    ];

    $kontak = [
        'Email Perusahaan' => $karyawan['company_email'] ?? null,
        'Email Pribadi' => $karyawan['personal_email'] ?? null,
        'Nomor Ponsel' => $karyawan['cell_number'] ?? null,
        'Kontak Darurat' => $karyawan['emergency_phone_number'] ?? null,
        'Alamat' => $karyawan['current_address'] ?? ($karyawan['permanent_address'] ?? null),
    ];

    $pekerjaan = [
        'Nomor Karyawan' => $karyawan['name'] ?? null,
        'Perusahaan' => $karyawan['company'] ?? null,
        'Departemen' => $karyawan['department'] ?? null,
        'Jabatan' => $karyawan['designation'] ?? null,
        'Cabang' => $karyawan['branch'] ?? null,
        'Tanggal Bergabung' => $karyawan['date_of_joining'] ?? null,
        'Jenis Pekerjaan' => $karyawan['employment_type'] ?? null,
    ];

    // Nilai berupa [nama tampilan, keterangan kecil di bawahnya].
    $penyetuju = [
        'Atasan Langsung' => [$karyawan['reports_to'] ?? null, null],
        'Penyetuju Cuti' => [
            $karyawan['leave_approver_name'] ?? ($karyawan['leave_approver'] ?? null),
            $karyawan['leave_approver'] ?? null,
        ],
        'Penyetuju Biaya' => [
            $karyawan['expense_approver_name'] ?? ($karyawan['expense_approver'] ?? null),
            $karyawan['expense_approver'] ?? null,
        ],
        'Penyetuju Permintaan Sif' => [
            $karyawan['shift_request_approver_name'] ?? ($karyawan['shift_request_approver'] ?? null),
            $karyawan['shift_request_approver'] ?? null,
        ],
    ];
@endphp

@extends('layouts.app')

@section('title', $nama)
@section('heading', $profilSendiri ? 'Profil Saya' : $nama)
@section('subheading', $karyawan['designation'] ?? 'Data karyawan')

@section('content')
    @if (session('success'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">
            {{ session('success') }}
        </div>
    @endif

    <div class="mb-4 flex items-center justify-between gap-2">
        <a href="{{ $profilSendiri ? route('dashboard') : route('employees.index') }}"
           class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-primary">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M15 18l-6-6 6-6"/>
            </svg>
            Kembali
        </a>

        @if (auth()->user()->isHrManager())
            <a href="{{ route('employees.edit', $karyawan['name']) }}" class="btn-outline">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 20h4l10-10-4-4L4 16v4zM14 6l4 4"/>
                </svg>
                Ubah Data
            </a>
        @endif
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Kartu identitas --}}
        <x-card class="lg:col-span-1">
            <div class="flex flex-col items-center text-center">
                @if (! empty($karyawan['image']))
                    <img src="{{ rtrim(config('erp.url'), '/').$karyawan['image'] }}" alt="{{ $nama }}"
                         class="h-28 w-28 rounded-full object-cover ring-4 ring-slate-100">
                @else
                    <span class="flex h-28 w-28 items-center justify-center rounded-full bg-primary/10 text-3xl font-semibold text-primary">
                        {{ strtoupper(mb_substr($nama, 0, 2)) }}
                    </span>
                @endif

                <h2 class="mt-4 text-lg font-semibold text-dark">{{ $nama }}</h2>
                <p class="text-sm text-slate-500">{{ $karyawan['designation'] ?? '—' }}</p>
                <p class="mt-0.5 text-xs text-slate-400">{{ $karyawan['department'] ?? '—' }}</p>

                <div class="mt-3">
                    <x-badge :color="($karyawan['status'] ?? '') === 'Active' ? 'success' : 'slate'">
                        {{ ['Active' => 'Aktif', 'Left' => 'Keluar', 'Inactive' => 'Tidak Aktif', 'Suspended' => 'Ditangguhkan'][$karyawan['status'] ?? ''] ?? ($karyawan['status'] ?? '—') }}
                    </x-badge>
                </div>

                @if (! empty($karyawan['user_id']))
                    <p class="mt-4 break-all text-xs text-slate-400">{{ $karyawan['user_id'] }}</p>
                @endif
            </div>
        </x-card>

        {{-- Rincian --}}
        <div class="space-y-4 lg:col-span-2">
            <x-card title="Data Kepegawaian">
                <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2">
                    @foreach ($pekerjaan as $label => $nilai)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                            <dd class="mt-0.5 text-sm text-dark">
                                {{ $nilai
                                    ? (str_contains(strtolower($label), 'tanggal')
                                        ? \Illuminate\Support\Carbon::parse($nilai)->translatedFormat('d F Y')
                                        : $nilai)
                                    : '—' }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>

            <x-card title="Atasan & Penyetuju">
                <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2">
                    @foreach ($penyetuju as $label => [$nilai, $keterangan])
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                            <dd class="mt-0.5 text-sm text-dark">{{ $nilai ?: 'Belum ditentukan' }}</dd>
                            @if ($nilai && $keterangan && $keterangan !== $nilai)
                                <p class="break-all text-xs text-slate-400">{{ $keterangan }}</p>
                            @endif
                        </div>
                    @endforeach
                </dl>
            </x-card>

            <x-card title="Data Pribadi">
                <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2">
                    @foreach ($dataPribadi as $label => $nilai)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                            <dd class="mt-0.5 text-sm text-dark">
                                {{ $nilai
                                    ? ($label === 'Tanggal Lahir'
                                        ? \Illuminate\Support\Carbon::parse($nilai)->translatedFormat('d F Y')
                                        : $nilai)
                                    : '—' }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>

            <x-card title="Kontak">
                <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2">
                    @foreach ($kontak as $label => $nilai)
                        <div class="{{ $label === 'Alamat' ? 'sm:col-span-2' : '' }}">
                            <dt class="text-xs uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                            <dd class="mt-0.5 break-words text-sm text-dark">{{ $nilai ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>
        </div>
    </div>
@endsection
