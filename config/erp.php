<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Koneksi ERP HPY
    |--------------------------------------------------------------------------
    |
    | Konfigurasi koneksi REST API ke server ERP HPY. Seluruh data master
    | (karyawan, kehadiran, cuti, penggajian) tetap berada di ERP HPY;
    | portal ini hanya menyimpan sesi, cache, log, dan pemetaan pengguna.
    |
    */

    'url' => rtrim(env('ERP_API_URL', 'http://localhost'), '/'),

    'api_key' => env('ERP_API_KEY'),
    'api_secret' => env('ERP_API_SECRET'),

    // Akun ERP untuk proses di luar sesi browser (perintah terminal) bila kunci API tidak tersedia/ditolak.
    'user' => env('ERP_USER'),
    'password' => env('ERP_PASSWORD'),

    'timeout' => (int) env('ERP_TIMEOUT', 30),
    /*
    | Jam masuk/pulang dari remarks Employee Checkin (KHUSUS GACIMA).
    | Aplikasi absen gacima membuat Attendance tanpa in_time/out_time; jam tap
    | sebenarnya hanya ada di teks remarks Employee Checkin. Aktif otomatis
    | bila ERP_API_URL memuat "gacima"; paksa lewat ERP_JAM_DARI_REMARKS.
    */
    'jam_dari_remarks' => filter_var(
        env('ERP_JAM_DARI_REMARKS', str_contains(strtolower((string) env('ERP_API_URL', '')), 'gacima')),
        FILTER_VALIDATE_BOOL
    ),
    'batas_terlambat' => env('ERP_BATAS_TERLAMBAT', '08:00:00'),

    /*
    | Rantai kirim data mesin absen ke ERP.
    | 'server' = portal hanya memasukkan Absensi; Server Script ERP "Absensi Mesin -
    |            Checkin dan Attendance" (resources/erp/server-script) membuat
    |            Employee Checkin + Attendance dengan jam tap. Dipakai soilens.
    | 'portal' = portal membuat ketiga dokumen sendiri (cara lama).
    */
    'rantai_absensi' => env('ERP_RANTAI_ABSENSI', 'server'),

    /*
    | Tap sebelum jam ini dihitung sebagai jam pulang hari sebelumnya bila hari
    | sebelumnya baru punya satu tap (lembur lewat tengah malam). null = nonaktif.
    */
    'batas_lintas_hari' => env('ERP_BATAS_LINTAS_HARI', '05:00'),

    'verify_ssl' => filter_var(env('ERP_VERIFY_SSL', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Sesi Pengguna
    |--------------------------------------------------------------------------
    |
    | Nama key session Laravel untuk menyimpan cookie sesi ERP, serta lama
    | cache validasi sesi (dalam detik) agar tidak memanggil API tiap request.
    |
    */

    'session_key' => 'erp_sid',
    'session_validation_ttl' => (int) env('ERP_SESSION_TTL', 300),

    /*
    |--------------------------------------------------------------------------
    | Pemetaan Peran
    |--------------------------------------------------------------------------
    |
    | Peran pada ERP HPY dipetakan menjadi peran internal portal.
    | Urutan menentukan prioritas (paling atas menang).
    |
    */

    'role_map' => [
        'Administrator' => 'hr_manager', // akun super ERP tidak membawa peran HR, tetap beri akses penuh
        'HR Manager' => 'hr_manager',
        'HR User' => 'hr_user',
        'Employee' => 'employee',
    ],

    'default_role' => 'employee',

    /*
    |--------------------------------------------------------------------------
    | Endpoint & Nama Metode Server
    |--------------------------------------------------------------------------
    |
    | Dikumpulkan di satu tempat agar pemanggilan di kode aplikasi tetap netral
    | dan mudah disesuaikan bila endpoint pada server ERP HPY berubah.
    |
    */

    'endpoints' => [
        'login' => 'api/method/login',
        'logout' => 'api/method/logout',
        'resource' => 'api/resource',
        'method' => 'api/method',
    ],

    'methods' => [
        'logged_user' => 'frappe.auth.get_logged_user',
        'download_pdf' => 'frappe.utils.print_format.download_pdf',

        // Jalur metode saldo cuti berbeda antar versi server. Dicoba berurutan.
        'leave_balance' => [
            'erpnext.hr.doctype.leave_application.leave_application.get_leave_balance_on',
            'hrms.hr.doctype.leave_application.leave_application.get_leave_balance_on',
        ],
    ],

];
