<?php

/*
|--------------------------------------------------------------------------
| Laporan Kehadiran Bulanan
|--------------------------------------------------------------------------
|
| Pengaturan laporan matriks kehadiran (pengganti "Monthly Attendance Sheet"
| pada ERP HPY). Data kehadiran tetap diambil dari ERP HPY; berkas ini hanya
| mengatur cara menampilkannya.
|
*/

return [

    // Hari akhir pekan (0 = Minggu … 6 = Sabtu). Hari-hari ini tidak dihitung
    // sebagai hari kerja bila tidak ada catatan kehadiran.
    'akhir_pekan' => [0, 6],

    // Lama laporan disimpan di cache (detik) agar pergantian tampilan, pencarian,
    // dan pengurutan tidak memanggil ERP HPY berulang kali.
    'cache_detik' => (int) env('LAPORAN_KEHADIRAN_CACHE', 120),

    // Store cache untuk laporan berukuran besar. Laporan sebulan penuh bisa
    // melebihi `max_allowed_packet` MySQL (bawaan XAMPP 1 MB), sehingga store
    // `database` gagal menyimpannya; `file` tidak punya batas tersebut.
    'cache_store' => env('LAPORAN_KEHADIRAN_CACHE_STORE', 'file'),

    // Jumlah baris karyawan per halaman pada tampilan matriks.
    'per_halaman' => 25,

    // Panjang maksimal penyaring rentang tanggal (hari) pada halaman Kehadiran
    // dan Laporan Kehadiran, agar permintaan ke ERP HPY dan matriks tetap ringan.
    'rentang_maks_hari' => 92,

    // Hanya catatan kehadiran yang sudah disubmit (docstatus = 1) yang dihitung.
    'hanya_tersubmit' => true,

];
