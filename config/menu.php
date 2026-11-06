<?php

/*
|--------------------------------------------------------------------------
| Menu utama sidebar
|--------------------------------------------------------------------------
|
| 'peran' menentukan siapa yang boleh melihat menu; null berarti semua peran.
| Grup modul ERP (Performance, Penggajian, dst.) diatur di config/modul_erp.php.
|
| Menu mana yang tampil diatur akun Administrator lewat halaman
| Pengaturan Menu (lihat App\Services\MenuService); daftar di sini adalah
| seluruh menu yang tersedia.
|
*/

return [

    // Menu yang tidak boleh disembunyikan (kunci = nama rute).
    'wajib' => ['dashboard'],

    'utama' => [
        ['route' => 'dashboard', 'label' => 'Dashboard', 'peran' => null,
            'icon' => 'M3 12l9-9 9 9M5 10v10h14V10'],
        ['route' => 'employees.index', 'label' => 'Karyawan', 'peran' => ['hr_manager', 'hr_user'],
            'icon' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87M12 12a4 4 0 100-8 4 4 0 000 8z'],
        // Sementara disembunyikan dari menu; halaman /checkin tetap bisa diakses langsung.
        // ['route' => 'checkin.index', 'label' => 'Absensi Saya', 'peran' => null,
        //     'icon' => 'M12 8v4l3 2M12 21a9 9 0 110-18 9 9 0 010 18z'],
        ['route' => 'attendance.index', 'label' => 'Kehadiran', 'peran' => null,
            'icon' => 'M8 3v4M16 3v4M3 9h18M4 5h16v16H4z'],
        ['route' => 'laporan-kehadiran.index', 'label' => 'Laporan Kehadiran', 'peran' => null,
            'icon' => 'M4 5h16v14H4zM4 10h16M4 15h16M10 10v9M15 10v9'],
        ['route' => 'laporan-ulang-tahun.index', 'label' => 'Ulang Tahun', 'peran' => null,
            'icon' => 'M4 10h16v10H4zM2 10l10-6 10 6M12 4v16M8 14h.01M16 14h.01'],
        ['route' => 'laporan-kerja-libur.index', 'label' => 'Kerja di Hari Libur', 'peran' => null,
            'icon' => 'M8 3v4M16 3v4M3 9h18M4 5h16v16H4zM9 14l2 2 4-4'],
        ['route' => 'import-absensi.index', 'label' => 'Import Absensi', 'peran' => ['hr_manager', 'hr_user'],
            'icon' => 'M12 16V4m0 0l-4 4m4-4l4 4M4 20h16'],
        ['route' => 'leave.index', 'label' => 'Cuti', 'peran' => null,
            'icon' => 'M9 12l2 2 4-4M5 4h14v16H5z'],
        ['route' => 'leave-allocation.index', 'label' => 'Alokasi Cuti', 'peran' => null,
            'icon' => 'M4 6h16M4 12h10M4 18h6M17 15l2 2 4-4'],
        ['route' => 'holiday.index', 'label' => 'Hari Libur', 'peran' => null,
            'icon' => 'M12 3v18M3 12h18M6 6l12 12M18 6L6 18'],
    ],

];
