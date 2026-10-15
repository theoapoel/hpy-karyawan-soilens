<?php

/*
|--------------------------------------------------------------------------
| Modul ERP HPY (Performance, Recruitment, Lifecycle, Training, Loans)
|--------------------------------------------------------------------------
|
| Konfigurasi deklaratif per doctype ERP. Satu set service + komponen
| Livewire generik membaca konfigurasi ini untuk menampilkan daftar,
| detail, formulir pembuatan, dan aksi perubahan status.
|
| Kunci penting per modul:
|  - doctype        : nama doctype pada ERP HPY (ERPNext v13).
|  - peran          : peran yang boleh membuka halaman; null = semua peran.
|  - milik_karyawan : nama field pemilik; karyawan biasa hanya melihat miliknya.
|                     null = data umum (semua baris tampil sesuai peran).
|  - kolom          : kolom tabel daftar. tipe: teks|tanggal|waktu|angka|uang|status
|  - status         : field status + peta label & warna badge.
|  - form           : field formulir pembuatan; null = hanya baca dari portal.
|                     tipe: teks|textarea|editor|tanggal|waktu|angka|uang|pilih|link|centang
|  - form_peran     : peran yang boleh membuat dokumen baru.
|  - bawaan         : nilai default saat menyimpan. Placeholder: @employee,
|                     @company, @today, @now, @user.
|  - aksi_status    : tombol perubahan status (mis. persetujuan pinjaman).
|  - detail         : field yang ditampilkan pada halaman detail.
|  - anak           : tabel anak yang ditampilkan pada halaman detail.
|
*/

return [

    'grup' => [
        'performance' => [
            'label' => 'Performance',
            'icon' => 'M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
            'modul' => ['appraisal', 'appraisal-template'],
        ],
        'recruitment' => [
            'label' => 'Recruitment',
            'icon' => 'M21 13.2V19a2 2 0 01-2 2H5a2 2 0 01-2-2v-5.8M12 3a3 3 0 013 3v1H9V6a3 3 0 013-3zM3 8h18v4a2 2 0 01-2 2H5a2 2 0 01-2-2V8z',
            'modul' => ['job-opening', 'job-applicant', 'job-offer', 'staffing-plan'],
        ],
        'lifecycle' => [
            'label' => 'Employee Lifecycle',
            'icon' => 'M4 4v5h5M20 20v-5h-5M4 9a8 8 0 0114-3M20 15a8 8 0 01-14 3',
            'modul' => ['onboarding', 'separation', 'transfer', 'promotion', 'grievance', 'skill-map'],
        ],
        'training' => [
            'label' => 'Training',
            'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0v7m-6-4v-3.5M18 17v-3.5',
            'modul' => ['training-program', 'training-event', 'training-result', 'training-feedback'],
        ],
        'loan' => [
            'label' => 'Pinjaman',
            'icon' => 'M12 8c-2.2 0-4 1.1-4 2.5S9.8 13 12 13s4 1.1 4 2.5-1.8 2.5-4 2.5m0-10V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z',
            'modul' => ['loan-application', 'loan', 'loan-repayment'],
        ],
        'klaim' => [
            'label' => 'Advance dan Expense',
            'icon' => 'M21 12V7H5a2 2 0 010-4h14v4M3 5v14a2 2 0 002 2h16v-5M18 12a2 2 0 100 4 2 2 0 000-4z',
            'modul' => ['employee-advance', 'expense-claim'],
        ],
        'payroll' => [
            'label' => 'Penggajian',
            'icon' => 'M3 7h18v10H3zM12 9.5a2.5 2.5 0 100 5 2.5 2.5 0 000-5zM6 12h.01M18 12h.01',
            // Modul tunjangan fleksibel (employee-benefit-application, employee-benefit-claim)
            // disembunyikan: butuh komponen Flexible Benefit + max_benefits pada Struktur Gaji,
            // tidak dipakai pada struktur gaji Indonesia. Tambahkan kembali ke daftar bila diperlukan.
            'modul' => [
                'payroll-entry', 'salary-slip', 'salary-structure', 'salary-structure-assignment',
                'salary-component', 'additional-salary', 'employee-incentive', 'retention-bonus',
                'payroll-period', 'income-tax-slab',
            ],
            // Tautan ke halaman khusus (bukan modul generik). peran null = semua.
            'tautan' => [
                ['route' => 'payroll.pengaturan', 'label' => 'Pengaturan Payroll', 'peran' => ['hr_manager']],
            ],
        ],
    ],

    'modul' => [

        /* -----------------------------------------------------------------
         | 5. Performance
         |----------------------------------------------------------------- */

        'appraisal' => [
            'doctype' => 'Appraisal',
            'label' => 'Appraisal',
            'deskripsi' => 'Penilaian kinerja karyawan beserta skor sasaran (KRA).',
            'peran' => null,
            'milik_karyawan' => 'employee',
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'kra_template', 'label' => 'Template KPI'],
                ['field' => 'start_date', 'label' => 'Mulai', 'tipe' => 'tanggal'],
                ['field' => 'end_date', 'label' => 'Selesai', 'tipe' => 'tanggal'],
                ['field' => 'total_score', 'label' => 'Skor', 'tipe' => 'angka'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'status',
                'peta' => [
                    'Draft' => ['label' => 'Draf', 'warna' => 'slate'],
                    'Submitted' => ['label' => 'Diajukan', 'warna' => 'primary'],
                    'Completed' => ['label' => 'Selesai', 'warna' => 'success'],
                    'Cancelled' => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true],
                ['field' => 'kra_template', 'label' => 'Template KPI', 'tipe' => 'link', 'doctype' => 'Appraisal Template', 'wajib' => true],
                ['field' => 'start_date', 'label' => 'Tanggal Mulai', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'end_date', 'label' => 'Tanggal Selesai', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'remarks', 'label' => 'Catatan', 'tipe' => 'textarea'],
            ],
            'bawaan' => ['company' => '@company', 'status' => 'Draft'],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'kra_template', 'label' => 'Template KPI'],
                ['field' => 'start_date', 'label' => 'Tanggal Mulai', 'tipe' => 'tanggal'],
                ['field' => 'end_date', 'label' => 'Tanggal Selesai', 'tipe' => 'tanggal'],
                ['field' => 'total_score', 'label' => 'Skor Total', 'tipe' => 'angka'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'remarks', 'label' => 'Catatan'],
            ],
            'anak' => [
                ['field' => 'goals', 'label' => 'Sasaran (KRA)', 'kolom' => [
                    ['field' => 'kra', 'label' => 'KRA'],
                    ['field' => 'per_weightage', 'label' => 'Bobot (%)', 'tipe' => 'angka'],
                    ['field' => 'score', 'label' => 'Skor (0-5)', 'tipe' => 'angka'],
                    ['field' => 'score_earned', 'label' => 'Skor Tertimbang', 'tipe' => 'angka'],
                ]],
            ],
        ],

        'appraisal-template' => [
            'doctype' => 'Appraisal Template',
            'label' => 'Appraisal Template',
            'deskripsi' => 'Template KPI berisi daftar KRA dan bobot penilaian.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nama Template'],
                ['field' => 'description', 'label' => 'Keterangan'],
            ],
            'field_tambahan' => ['description'],
            'form_peran' => ['hr_manager'],
            'form' => [
                ['field' => 'kra_title', 'label' => 'Nama Template', 'tipe' => 'teks', 'wajib' => true],
                ['field' => 'description', 'label' => 'Keterangan', 'tipe' => 'textarea'],
            ],
            'anak_form' => [
                'wajib' => true,
                'field' => 'goals',
                'label' => 'Daftar KRA (total bobot harus 100)',
                'kolom' => [
                    ['field' => 'kra', 'label' => 'KRA', 'tipe' => 'teks', 'wajib' => true],
                    ['field' => 'per_weightage', 'label' => 'Bobot (%)', 'tipe' => 'angka', 'wajib' => true],
                ],
            ],
            'detail' => [
                ['field' => 'description', 'label' => 'Keterangan'],
            ],
            'anak' => [
                ['field' => 'goals', 'label' => 'Daftar KRA', 'kolom' => [
                    ['field' => 'kra', 'label' => 'KRA'],
                    ['field' => 'per_weightage', 'label' => 'Bobot (%)', 'tipe' => 'angka'],
                ]],
            ],
        ],

        /* -----------------------------------------------------------------
         | 6. Recruitment
         |----------------------------------------------------------------- */

        'job-opening' => [
            'doctype' => 'Job Opening',
            'label' => 'Job Opening',
            'deskripsi' => 'Lowongan pekerjaan yang sedang dibuka.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'job_title', 'label' => 'Judul Lowongan'],
                ['field' => 'designation', 'label' => 'Jabatan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'status',
                'peta' => [
                    'Open' => ['label' => 'Dibuka', 'warna' => 'success'],
                    'Closed' => ['label' => 'Ditutup', 'warna' => 'slate'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'job_title', 'label' => 'Judul Lowongan', 'tipe' => 'teks', 'wajib' => true],
                ['field' => 'designation', 'label' => 'Jabatan', 'tipe' => 'link', 'doctype' => 'Designation', 'wajib' => true],
                ['field' => 'department', 'label' => 'Departemen', 'tipe' => 'link', 'doctype' => 'Department'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'pilih', 'pilihan' => ['Open' => 'Dibuka', 'Closed' => 'Ditutup']],
                ['field' => 'description', 'label' => 'Deskripsi Pekerjaan', 'tipe' => 'textarea'],
            ],
            'bawaan' => ['company' => '@company'],
            'aksi_status' => [
                'peran' => ['hr_manager', 'hr_user'],
                'pilihan' => ['Open' => 'Buka Lowongan', 'Closed' => 'Tutup Lowongan'],
            ],
            'detail' => [
                ['field' => 'job_title', 'label' => 'Judul Lowongan'],
                ['field' => 'designation', 'label' => 'Jabatan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'planned_vacancies', 'label' => 'Rencana Lowongan', 'tipe' => 'angka'],
                ['field' => 'description', 'label' => 'Deskripsi', 'tipe' => 'html'],
            ],
        ],

        'job-applicant' => [
            'doctype' => 'Job Applicant',
            'label' => 'Job Applicant',
            'deskripsi' => 'Pelamar kerja beserta status seleksinya.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'applicant_name', 'label' => 'Nama Pelamar'],
                ['field' => 'email_id', 'label' => 'Email'],
                ['field' => 'job_title', 'label' => 'Lowongan'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'status',
                'peta' => [
                    'Open' => ['label' => 'Baru', 'warna' => 'primary'],
                    'Replied' => ['label' => 'Dihubungi', 'warna' => 'secondary'],
                    'Hold' => ['label' => 'Ditunda', 'warna' => 'warning'],
                    'Accepted' => ['label' => 'Diterima', 'warna' => 'success'],
                    'Rejected' => ['label' => 'Ditolak', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'applicant_name', 'label' => 'Nama Pelamar', 'tipe' => 'teks', 'wajib' => true],
                ['field' => 'email_id', 'label' => 'Email', 'tipe' => 'teks', 'wajib' => true],
                ['field' => 'phone_number', 'label' => 'Nomor Telepon', 'tipe' => 'teks'],
                ['field' => 'job_title', 'label' => 'Lowongan', 'tipe' => 'link', 'doctype' => 'Job Opening', 'label_field' => 'job_title'],
                ['field' => 'designation', 'label' => 'Jabatan', 'tipe' => 'link', 'doctype' => 'Designation'],
                ['field' => 'cover_letter', 'label' => 'Surat Lamaran', 'tipe' => 'textarea'],
                ['field' => 'resume_link', 'label' => 'Tautan CV', 'tipe' => 'teks'],
            ],
            'bawaan' => ['status' => 'Open'],
            'aksi_status' => [
                'peran' => ['hr_manager', 'hr_user'],
                'pilihan' => [
                    'Replied' => 'Tandai Dihubungi',
                    'Hold' => 'Tunda',
                    'Accepted' => 'Terima',
                    'Rejected' => 'Tolak',
                ],
            ],
            'detail' => [
                ['field' => 'applicant_name', 'label' => 'Nama Pelamar'],
                ['field' => 'email_id', 'label' => 'Email'],
                ['field' => 'phone_number', 'label' => 'Telepon'],
                ['field' => 'job_title', 'label' => 'Lowongan'],
                ['field' => 'designation', 'label' => 'Jabatan'],
                ['field' => 'source', 'label' => 'Sumber'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'resume_link', 'label' => 'Tautan CV'],
                ['field' => 'cover_letter', 'label' => 'Surat Lamaran'],
            ],
        ],

        'job-offer' => [
            'doctype' => 'Job Offer',
            'label' => 'Job Offer',
            'deskripsi' => 'Surat penawaran kerja untuk pelamar.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'applicant_name', 'label' => 'Pelamar'],
                ['field' => 'designation', 'label' => 'Jabatan'],
                ['field' => 'offer_date', 'label' => 'Tanggal Penawaran', 'tipe' => 'tanggal'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'status',
                'peta' => [
                    'Awaiting Response' => ['label' => 'Menunggu Jawaban', 'warna' => 'warning'],
                    'Accepted' => ['label' => 'Diterima', 'warna' => 'success'],
                    'Rejected' => ['label' => 'Ditolak', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager'],
            'form' => [
                ['field' => 'job_applicant', 'label' => 'Pelamar', 'tipe' => 'link', 'doctype' => 'Job Applicant', 'label_field' => 'applicant_name', 'wajib' => true],
                ['field' => 'offer_date', 'label' => 'Tanggal Penawaran', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'designation', 'label' => 'Jabatan', 'tipe' => 'link', 'doctype' => 'Designation', 'wajib' => true],
                ['field' => 'terms', 'label' => 'Syarat & Ketentuan', 'tipe' => 'textarea'],
            ],
            'bawaan' => ['company' => '@company', 'status' => 'Awaiting Response'],
            'aksi_status' => [
                'peran' => ['hr_manager'],
                'dari' => ['Awaiting Response'],
                'pilihan' => ['Accepted' => 'Tandai Diterima', 'Rejected' => 'Tandai Ditolak'],
            ],
            'detail' => [
                ['field' => 'applicant_name', 'label' => 'Pelamar'],
                ['field' => 'applicant_email', 'label' => 'Email'],
                ['field' => 'designation', 'label' => 'Jabatan'],
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'offer_date', 'label' => 'Tanggal Penawaran', 'tipe' => 'tanggal'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'terms', 'label' => 'Syarat & Ketentuan', 'tipe' => 'html'],
            ],
            'anak' => [
                ['field' => 'offer_terms', 'label' => 'Rincian Penawaran', 'kolom' => [
                    ['field' => 'offer_term', 'label' => 'Komponen'],
                    ['field' => 'value', 'label' => 'Nilai'],
                ]],
            ],
        ],

        'staffing-plan' => [
            'doctype' => 'Staffing Plan',
            'label' => 'Staffing Plan',
            'deskripsi' => 'Perencanaan kebutuhan tenaga kerja (headcount).',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nama Rencana'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'from_date', 'label' => 'Dari', 'tipe' => 'tanggal'],
                ['field' => 'to_date', 'label' => 'Sampai', 'tipe' => 'tanggal'],
                ['field' => 'total_estimated_budget', 'label' => 'Perkiraan Anggaran', 'tipe' => 'uang'],
            ],
            'form_peran' => ['hr_manager'],
            'form' => [
                ['field' => 'name', 'label' => 'Nama Rencana', 'tipe' => 'teks', 'wajib' => true],
                ['field' => 'department', 'label' => 'Departemen', 'tipe' => 'link', 'doctype' => 'Department'],
                ['field' => 'from_date', 'label' => 'Dari Tanggal', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'to_date', 'label' => 'Sampai Tanggal', 'tipe' => 'tanggal', 'wajib' => true],
            ],
            'bawaan' => ['company' => '@company'],
            'anak_form' => [
                'wajib' => true,
                'field' => 'staffing_details',
                'label' => 'Rincian Kebutuhan per Jabatan',
                'kolom' => [
                    ['field' => 'designation', 'label' => 'Jabatan', 'tipe' => 'link', 'doctype' => 'Designation', 'wajib' => true],
                    ['field' => 'vacancies', 'label' => 'Lowongan', 'tipe' => 'angka'],
                    ['field' => 'number_of_positions', 'label' => 'Target Posisi', 'tipe' => 'angka'],
                    ['field' => 'estimated_cost_per_position', 'label' => 'Biaya/Posisi', 'tipe' => 'angka'],
                ],
            ],
            'detail' => [
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'from_date', 'label' => 'Dari Tanggal', 'tipe' => 'tanggal'],
                ['field' => 'to_date', 'label' => 'Sampai Tanggal', 'tipe' => 'tanggal'],
                ['field' => 'total_estimated_budget', 'label' => 'Total Perkiraan Anggaran', 'tipe' => 'uang'],
            ],
            'anak' => [
                ['field' => 'staffing_details', 'label' => 'Rincian Kebutuhan', 'kolom' => [
                    ['field' => 'designation', 'label' => 'Jabatan'],
                    ['field' => 'vacancies', 'label' => 'Lowongan', 'tipe' => 'angka'],
                    ['field' => 'current_count', 'label' => 'Saat Ini', 'tipe' => 'angka'],
                    ['field' => 'number_of_positions', 'label' => 'Target Posisi', 'tipe' => 'angka'],
                    ['field' => 'estimated_cost_per_position', 'label' => 'Biaya per Posisi', 'tipe' => 'uang'],
                ]],
            ],
        ],

        /* -----------------------------------------------------------------
         | 7. Employee Lifecycle
         |----------------------------------------------------------------- */

        'onboarding' => [
            'doctype' => 'Employee Onboarding',
            'label' => 'Employee Onboarding',
            'deskripsi' => 'Checklist proses onboarding karyawan baru.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'date_of_joining', 'label' => 'Tanggal Bergabung', 'tipe' => 'tanggal'],
                ['field' => 'boarding_status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'boarding_status',
                'peta' => [
                    'Pending' => ['label' => 'Menunggu', 'warna' => 'warning'],
                    'In Process' => ['label' => 'Berjalan', 'warna' => 'primary'],
                    'Completed' => ['label' => 'Selesai', 'warna' => 'success'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'job_applicant', 'label' => 'Pelamar', 'tipe' => 'link', 'doctype' => 'Job Applicant', 'label_field' => 'applicant_name', 'wajib' => true],
                ['field' => 'job_offer', 'label' => 'Job Offer', 'tipe' => 'link', 'doctype' => 'Job Offer', 'label_field' => 'applicant_name', 'wajib' => true],
                ['field' => 'employee_name', 'label' => 'Nama Karyawan', 'tipe' => 'teks', 'wajib' => true],
                ['field' => 'date_of_joining', 'label' => 'Tanggal Bergabung', 'tipe' => 'tanggal'],
                ['field' => 'employee_onboarding_template', 'label' => 'Template Onboarding', 'tipe' => 'link', 'doctype' => 'Employee Onboarding Template'],
                ['field' => 'department', 'label' => 'Departemen', 'tipe' => 'link', 'doctype' => 'Department'],
                ['field' => 'designation', 'label' => 'Jabatan', 'tipe' => 'link', 'doctype' => 'Designation'],
            ],
            'bawaan' => ['company' => '@company', 'boarding_status' => 'Pending'],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'job_applicant', 'label' => 'Pelamar'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'designation', 'label' => 'Jabatan'],
                ['field' => 'date_of_joining', 'label' => 'Tanggal Bergabung', 'tipe' => 'tanggal'],
                ['field' => 'boarding_status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'anak' => [
                ['field' => 'activities', 'label' => 'Aktivitas Onboarding', 'kolom' => [
                    ['field' => 'activity_name', 'label' => 'Aktivitas'],
                    ['field' => 'user', 'label' => 'Penanggung Jawab'],
                    ['field' => 'required_for_employee_creation', 'label' => 'Wajib', 'tipe' => 'centang'],
                    ['field' => 'task', 'label' => 'Tugas (Task ERP)'],
                ]],
            ],
        ],

        'separation' => [
            'doctype' => 'Employee Separation',
            'label' => 'Employee Separation',
            'deskripsi' => 'Proses resign dan exit clearance karyawan.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'resignation_letter_date', 'label' => 'Tanggal Surat Resign', 'tipe' => 'tanggal'],
                ['field' => 'boarding_status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'boarding_status',
                'peta' => [
                    'Pending' => ['label' => 'Menunggu', 'warna' => 'warning'],
                    'In Process' => ['label' => 'Berjalan', 'warna' => 'primary'],
                    'Completed' => ['label' => 'Selesai', 'warna' => 'success'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true],
                ['field' => 'employee_separation_template', 'label' => 'Template Exit Clearance', 'tipe' => 'link', 'doctype' => 'Employee Separation Template'],
                ['field' => 'exit_interview', 'label' => 'Catatan Exit Interview', 'tipe' => 'textarea'],
            ],
            'bawaan' => ['company' => '@company', 'boarding_status' => 'Pending'],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'designation', 'label' => 'Jabatan'],
                ['field' => 'resignation_letter_date', 'label' => 'Tanggal Surat Resign', 'tipe' => 'tanggal'],
                ['field' => 'boarding_status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'exit_interview', 'label' => 'Exit Interview', 'tipe' => 'html'],
            ],
            'anak' => [
                ['field' => 'activities', 'label' => 'Aktivitas Exit Clearance', 'kolom' => [
                    ['field' => 'activity_name', 'label' => 'Aktivitas'],
                    ['field' => 'user', 'label' => 'Penanggung Jawab'],
                    ['field' => 'task', 'label' => 'Tugas (Task ERP)'],
                ]],
            ],
        ],

        'transfer' => [
            'doctype' => 'Employee Transfer',
            'label' => 'Transfer',
            'deskripsi' => 'Mutasi atau pemindahan karyawan.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'transfer_date', 'label' => 'Tanggal Mutasi', 'tipe' => 'tanggal'],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true],
                ['field' => 'transfer_date', 'label' => 'Tanggal Mutasi', 'tipe' => 'tanggal', 'wajib' => true],
            ],
            'bawaan' => ['company' => '@company'],
            'anak_form' => [
                'wajib' => true,
                'field' => 'transfer_details',
                'label' => 'Rincian Perubahan (mis. property: Departemen, fieldname: department)',
                'kolom' => [
                    ['field' => 'property', 'label' => 'Properti', 'tipe' => 'teks', 'wajib' => true],
                    ['field' => 'fieldname', 'label' => 'Fieldname ERP', 'tipe' => 'teks'],
                    ['field' => 'current', 'label' => 'Sebelum', 'tipe' => 'teks'],
                    ['field' => 'new', 'label' => 'Sesudah', 'tipe' => 'teks'],
                ],
            ],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'transfer_date', 'label' => 'Tanggal Mutasi', 'tipe' => 'tanggal'],
                ['field' => 'new_company', 'label' => 'Perusahaan Baru'],
            ],
            'anak' => [
                ['field' => 'transfer_details', 'label' => 'Rincian Perubahan', 'kolom' => [
                    ['field' => 'property', 'label' => 'Properti'],
                    ['field' => 'current', 'label' => 'Sebelum'],
                    ['field' => 'new', 'label' => 'Sesudah'],
                ]],
            ],
        ],

        'promotion' => [
            'doctype' => 'Employee Promotion',
            'label' => 'Promotion',
            'deskripsi' => 'Kenaikan jabatan atau golongan karyawan.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'promotion_date', 'label' => 'Tanggal Promosi', 'tipe' => 'tanggal'],
            ],
            'form_peran' => ['hr_manager'],
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true],
                ['field' => 'promotion_date', 'label' => 'Tanggal Promosi', 'tipe' => 'tanggal', 'wajib' => true],
            ],
            'bawaan' => ['company' => '@company'],
            'anak_form' => [
                'wajib' => true,
                'field' => 'promotion_details',
                'label' => 'Rincian Perubahan (mis. property: Jabatan, fieldname: designation)',
                'kolom' => [
                    ['field' => 'property', 'label' => 'Properti', 'tipe' => 'teks', 'wajib' => true],
                    ['field' => 'fieldname', 'label' => 'Fieldname ERP', 'tipe' => 'teks'],
                    ['field' => 'current', 'label' => 'Sebelum', 'tipe' => 'teks'],
                    ['field' => 'new', 'label' => 'Sesudah', 'tipe' => 'teks'],
                ],
            ],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'promotion_date', 'label' => 'Tanggal Promosi', 'tipe' => 'tanggal'],
            ],
            'anak' => [
                ['field' => 'promotion_details', 'label' => 'Rincian Perubahan', 'kolom' => [
                    ['field' => 'property', 'label' => 'Properti'],
                    ['field' => 'current', 'label' => 'Sebelum'],
                    ['field' => 'new', 'label' => 'Sesudah'],
                ]],
            ],
        ],

        'grievance' => [
            'doctype' => 'Employee Grievance',
            'label' => 'Grievance',
            'deskripsi' => 'Pengaduan atau keluhan karyawan.',
            'peran' => null,
            'milik_karyawan' => 'raised_by',
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'subject', 'label' => 'Perihal'],
                ['field' => 'employee_name', 'label' => 'Pelapor'],
                ['field' => 'grievance_type', 'label' => 'Jenis'],
                ['field' => 'date', 'label' => 'Tanggal', 'tipe' => 'tanggal'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'status',
                'peta' => [
                    'Open' => ['label' => 'Terbuka', 'warna' => 'warning'],
                    'Investigated' => ['label' => 'Diselidiki', 'warna' => 'primary'],
                    'Resolved' => ['label' => 'Terselesaikan', 'warna' => 'success'],
                    'Invalid' => ['label' => 'Tidak Valid', 'warna' => 'slate'],
                ],
            ],
            'form_peran' => null, // semua karyawan boleh mengadu
            'form' => [
                ['field' => 'subject', 'label' => 'Perihal', 'tipe' => 'teks', 'wajib' => true],
                ['field' => 'date', 'label' => 'Tanggal Kejadian', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'grievance_type', 'label' => 'Jenis Pengaduan', 'tipe' => 'link', 'doctype' => 'Grievance Type', 'wajib' => true],
                ['field' => 'grievance_against', 'label' => 'Pihak Teradu (Karyawan)', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true],
                ['field' => 'description', 'label' => 'Uraian Kejadian', 'tipe' => 'textarea', 'wajib' => true],
                ['field' => 'cause_of_grievance', 'label' => 'Dugaan Penyebab', 'tipe' => 'textarea'],
            ],
            'bawaan' => [
                'raised_by' => '@employee',
                'status' => 'Open',
                'grievance_against_party' => 'Employee',
            ],
            'aksi_status' => [
                'peran' => ['hr_manager'],
                'pilihan' => [
                    'Investigated' => 'Tandai Diselidiki',
                    'Resolved' => 'Tandai Selesai',
                    'Invalid' => 'Tandai Tidak Valid',
                ],
            ],
            'detail' => [
                ['field' => 'subject', 'label' => 'Perihal'],
                ['field' => 'employee_name', 'label' => 'Pelapor'],
                ['field' => 'grievance_type', 'label' => 'Jenis'],
                ['field' => 'grievance_against', 'label' => 'Pihak Teradu'],
                ['field' => 'date', 'label' => 'Tanggal', 'tipe' => 'tanggal'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'description', 'label' => 'Uraian'],
                ['field' => 'cause_of_grievance', 'label' => 'Dugaan Penyebab'],
                ['field' => 'resolution_detail', 'label' => 'Penyelesaian'],
            ],
        ],

        'skill-map' => [
            'doctype' => 'Employee Skill Map',
            'label' => 'Skill Map',
            'deskripsi' => 'Pemetaan keahlian dan pelatihan karyawan.',
            'peran' => null,
            'milik_karyawan' => 'employee',
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Karyawan (ID)'],
                ['field' => 'employee_name', 'label' => 'Nama'],
                ['field' => 'designation', 'label' => 'Jabatan'],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true],
            ],
            'anak_form' => [
                'wajib' => true,
                'field' => 'employee_skills',
                'label' => 'Daftar Keahlian',
                'kolom' => [
                    ['field' => 'skill', 'label' => 'Skill', 'tipe' => 'link', 'doctype' => 'Skill', 'wajib' => true],
                    ['field' => 'proficiency', 'label' => 'Tingkat (1-5)', 'tipe' => 'angka', 'wajib' => true],
                    ['field' => 'evaluation_date', 'label' => 'Tgl Evaluasi', 'tipe' => 'tanggal'],
                ],
            ],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'designation', 'label' => 'Jabatan'],
            ],
            'anak' => [
                ['field' => 'employee_skills', 'label' => 'Keahlian', 'kolom' => [
                    ['field' => 'skill', 'label' => 'Skill'],
                    ['field' => 'proficiency', 'label' => 'Tingkat (1-5)', 'tipe' => 'angka'],
                    ['field' => 'evaluation_date', 'label' => 'Tanggal Evaluasi', 'tipe' => 'tanggal'],
                ]],
                ['field' => 'trainings', 'label' => 'Riwayat Pelatihan', 'kolom' => [
                    ['field' => 'training', 'label' => 'Pelatihan'],
                    ['field' => 'training_date', 'label' => 'Tanggal', 'tipe' => 'tanggal'],
                ]],
            ],
        ],

        /* -----------------------------------------------------------------
         | 8. Training
         |----------------------------------------------------------------- */

        'training-program' => [
            'doctype' => 'Training Program',
            'label' => 'Training Program',
            'deskripsi' => 'Program pelatihan yang tersedia.',
            'peran' => null,
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Program'],
                ['field' => 'trainer_name', 'label' => 'Pelatih'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'status',
                'peta' => [
                    'Scheduled' => ['label' => 'Terjadwal', 'warna' => 'primary'],
                    'Completed' => ['label' => 'Selesai', 'warna' => 'success'],
                    'Cancelled' => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'training_program', 'label' => 'Nama Program', 'tipe' => 'teks', 'wajib' => true],
                ['field' => 'trainer_name', 'label' => 'Nama Pelatih', 'tipe' => 'teks'],
                ['field' => 'trainer_email', 'label' => 'Email Pelatih', 'tipe' => 'teks'],
                ['field' => 'contact_number', 'label' => 'Nomor Kontak', 'tipe' => 'teks'],
                ['field' => 'description', 'label' => 'Deskripsi Program', 'tipe' => 'textarea', 'wajib' => true],
            ],
            'bawaan' => ['company' => '@company', 'status' => 'Scheduled'],
            'detail' => [
                ['field' => 'trainer_name', 'label' => 'Pelatih'],
                ['field' => 'trainer_email', 'label' => 'Email Pelatih'],
                ['field' => 'contact_number', 'label' => 'Kontak'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'description', 'label' => 'Deskripsi', 'tipe' => 'html'],
            ],
        ],

        'training-event' => [
            'doctype' => 'Training Event',
            'label' => 'Training Event',
            'deskripsi' => 'Jadwal kegiatan pelatihan beserta pesertanya.',
            'peran' => null,
            'milik_karyawan' => null,
            'urut' => 'start_time desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Kegiatan'],
                ['field' => 'training_program', 'label' => 'Program'],
                ['field' => 'type', 'label' => 'Jenis'],
                ['field' => 'start_time', 'label' => 'Mulai', 'tipe' => 'waktu'],
                ['field' => 'location', 'label' => 'Lokasi'],
                ['field' => 'event_status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'event_status',
                'peta' => [
                    'Scheduled' => ['label' => 'Terjadwal', 'warna' => 'primary'],
                    'Completed' => ['label' => 'Selesai', 'warna' => 'success'],
                    'Cancelled' => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'event_name', 'label' => 'Nama Kegiatan', 'tipe' => 'teks', 'wajib' => true],
                ['field' => 'training_program', 'label' => 'Program', 'tipe' => 'link', 'doctype' => 'Training Program'],
                ['field' => 'type', 'label' => 'Jenis', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => [
                    'Seminar' => 'Seminar', 'Theory' => 'Teori', 'Workshop' => 'Workshop',
                    'Conference' => 'Konferensi', 'Exam' => 'Ujian', 'Internet' => 'Daring', 'Self-Study' => 'Belajar Mandiri',
                ]],
                ['field' => 'level', 'label' => 'Tingkat', 'tipe' => 'pilih', 'pilihan' => [
                    'Beginner' => 'Pemula', 'Intermediate' => 'Menengah', 'Advance' => 'Lanjutan',
                ]],
                ['field' => 'trainer_name', 'label' => 'Nama Pelatih', 'tipe' => 'teks'],
                ['field' => 'location', 'label' => 'Lokasi', 'tipe' => 'teks', 'wajib' => true],
                ['field' => 'start_time', 'label' => 'Waktu Mulai', 'tipe' => 'waktu', 'wajib' => true],
                ['field' => 'end_time', 'label' => 'Waktu Selesai', 'tipe' => 'waktu', 'wajib' => true],
                ['field' => 'introduction', 'label' => 'Pengantar / Materi', 'tipe' => 'textarea', 'wajib' => true],
            ],
            'bawaan' => ['company' => '@company', 'event_status' => 'Scheduled'],
            'aksi_status' => [
                'peran' => ['hr_manager', 'hr_user'],
                'pilihan' => ['Completed' => 'Tandai Selesai', 'Cancelled' => 'Batalkan'],
                'dari' => ['Scheduled'],
            ],
            'detail' => [
                ['field' => 'training_program', 'label' => 'Program'],
                ['field' => 'type', 'label' => 'Jenis'],
                ['field' => 'level', 'label' => 'Tingkat'],
                ['field' => 'trainer_name', 'label' => 'Pelatih'],
                ['field' => 'location', 'label' => 'Lokasi'],
                ['field' => 'start_time', 'label' => 'Mulai', 'tipe' => 'waktu'],
                ['field' => 'end_time', 'label' => 'Selesai', 'tipe' => 'waktu'],
                ['field' => 'event_status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'introduction', 'label' => 'Pengantar', 'tipe' => 'html'],
            ],
            'anak' => [
                ['field' => 'employees', 'label' => 'Peserta', 'kolom' => [
                    ['field' => 'employee', 'label' => 'ID Karyawan'],
                    ['field' => 'employee_name', 'label' => 'Nama'],
                    ['field' => 'attendance', 'label' => 'Kehadiran'],
                ]],
            ],
        ],

        'training-result' => [
            'doctype' => 'Training Result',
            'label' => 'Training Result',
            'deskripsi' => 'Hasil dan nilai peserta pelatihan.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'training_event', 'label' => 'Kegiatan Pelatihan'],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'training_event', 'label' => 'Kegiatan Pelatihan', 'tipe' => 'link', 'doctype' => 'Training Event', 'wajib' => true],
            ],
            'anak_form' => [
                'wajib' => true,
                'field' => 'employees',
                'label' => 'Hasil Peserta',
                'kolom' => [
                    ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true],
                    ['field' => 'hours', 'label' => 'Jam', 'tipe' => 'angka'],
                    ['field' => 'grade', 'label' => 'Nilai', 'tipe' => 'teks'],
                    ['field' => 'comments', 'label' => 'Komentar', 'tipe' => 'teks'],
                ],
            ],
            'detail' => [
                ['field' => 'training_event', 'label' => 'Kegiatan Pelatihan'],
            ],
            'anak' => [
                ['field' => 'employees', 'label' => 'Hasil Peserta', 'kolom' => [
                    ['field' => 'employee', 'label' => 'ID Karyawan'],
                    ['field' => 'employee_name', 'label' => 'Nama'],
                    ['field' => 'hours', 'label' => 'Jam', 'tipe' => 'angka'],
                    ['field' => 'grade', 'label' => 'Nilai'],
                    ['field' => 'comments', 'label' => 'Komentar'],
                ]],
            ],
        ],

        'training-feedback' => [
            'doctype' => 'Training Feedback',
            'label' => 'Training Feedback',
            'deskripsi' => 'Umpan balik karyawan atas pelatihan yang diikuti.',
            'peran' => null,
            'milik_karyawan' => 'employee',
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'training_event', 'label' => 'Kegiatan'],
                ['field' => 'feedback', 'label' => 'Umpan Balik'],
            ],
            'form_peran' => null, // semua karyawan boleh memberi umpan balik
            'form' => [
                ['field' => 'training_event', 'label' => 'Kegiatan Pelatihan', 'tipe' => 'link', 'doctype' => 'Training Event', 'wajib' => true],
                ['field' => 'feedback', 'label' => 'Umpan Balik', 'tipe' => 'textarea', 'wajib' => true],
            ],
            'bawaan' => ['employee' => '@employee'],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'training_event', 'label' => 'Kegiatan'],
                ['field' => 'event_name', 'label' => 'Nama Kegiatan'],
                ['field' => 'trainer_name', 'label' => 'Pelatih'],
                ['field' => 'feedback', 'label' => 'Umpan Balik'],
            ],
        ],

        /* -----------------------------------------------------------------
         | 9. Loans
         |----------------------------------------------------------------- */

        'loan-application' => [
            'doctype' => 'Loan Application',
            'label' => 'Pengajuan Pinjaman',
            'deskripsi' => 'Pengajuan pinjaman karyawan; angsuran dipotong otomatis pada slip gaji setelah dicairkan di ERP HPY.',
            'peran' => null,
            'milik_karyawan' => 'applicant',
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'applicant_name', 'label' => 'Pemohon'],
                ['field' => 'loan_type', 'label' => 'Jenis Pinjaman'],
                ['field' => 'loan_amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                ['field' => 'posting_date', 'label' => 'Tanggal', 'tipe' => 'tanggal'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'status',
                'peta' => [
                    'Open' => ['label' => 'Menunggu', 'warna' => 'warning'],
                    'Approved' => ['label' => 'Disetujui', 'warna' => 'success'],
                    'Rejected' => ['label' => 'Ditolak', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => null, // semua karyawan boleh mengajukan
            'form' => [
                ['field' => 'loan_type', 'label' => 'Jenis Pinjaman', 'tipe' => 'link', 'doctype' => 'Loan Type', 'wajib' => true],
                ['field' => 'loan_amount', 'label' => 'Jumlah Pinjaman (Rp)', 'tipe' => 'uang', 'wajib' => true],
                ['field' => 'repayment_method', 'label' => 'Metode Angsuran', 'tipe' => 'pilih', 'pilihan' => [
                    'Repay Over Number of Periods' => 'Dicicil sekian periode',
                    'Repay Fixed Amount per Period' => 'Nominal tetap per periode',
                ]],
                ['field' => 'repayment_periods', 'label' => 'Jumlah Periode (bulan)', 'tipe' => 'angka'],
                ['field' => 'repayment_amount', 'label' => 'Angsuran per Periode (Rp)', 'tipe' => 'uang'],
                ['field' => 'description', 'label' => 'Keperluan', 'tipe' => 'textarea'],
            ],
            'bawaan' => [
                'applicant_type' => 'Employee',
                'applicant' => '@employee',
                'company' => '@company',
                'posting_date' => '@today',
                'status' => 'Open',
            ],
            'aksi_status' => [
                'peran' => ['hr_manager'],
                'dari' => ['Open'],
                'pilihan' => ['Approved' => 'Setujui', 'Rejected' => 'Tolak'],
            ],
            'detail' => [
                ['field' => 'applicant_name', 'label' => 'Pemohon'],
                ['field' => 'loan_type', 'label' => 'Jenis Pinjaman'],
                ['field' => 'loan_amount', 'label' => 'Jumlah Pinjaman', 'tipe' => 'uang'],
                ['field' => 'rate_of_interest', 'label' => 'Bunga (%)', 'tipe' => 'angka'],
                ['field' => 'repayment_method', 'label' => 'Metode Angsuran'],
                ['field' => 'repayment_periods', 'label' => 'Jumlah Periode', 'tipe' => 'angka'],
                ['field' => 'repayment_amount', 'label' => 'Angsuran per Periode', 'tipe' => 'uang'],
                ['field' => 'total_payable_amount', 'label' => 'Total Harus Dibayar', 'tipe' => 'uang'],
                ['field' => 'posting_date', 'label' => 'Tanggal Pengajuan', 'tipe' => 'tanggal'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'description', 'label' => 'Keperluan'],
            ],
        ],

        'loan' => [
            'doctype' => 'Loan',
            'label' => 'Pinjaman',
            'deskripsi' => 'Pinjaman aktif; pencairan dan penutupan dikelola di ERP HPY.',
            'peran' => null,
            'milik_karyawan' => 'applicant',
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'applicant_name', 'label' => 'Peminjam'],
                ['field' => 'loan_type', 'label' => 'Jenis'],
                ['field' => 'loan_amount', 'label' => 'Pokok', 'tipe' => 'uang'],
                ['field' => 'total_amount_paid', 'label' => 'Sudah Dibayar', 'tipe' => 'uang'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'status',
                'peta' => [
                    'Sanctioned' => ['label' => 'Disetujui', 'warna' => 'primary'],
                    'Partially Disbursed' => ['label' => 'Cair Sebagian', 'warna' => 'secondary'],
                    'Disbursed' => ['label' => 'Dicairkan', 'warna' => 'success'],
                    'Loan Closure Requested' => ['label' => 'Pengajuan Lunas', 'warna' => 'warning'],
                    'Closed' => ['label' => 'Lunas', 'warna' => 'slate'],
                ],
            ],
            'form' => null, // Pinjaman dibuat dari Loan Application yang disetujui di ERP HPY.
            'detail' => [
                ['field' => 'applicant_name', 'label' => 'Peminjam'],
                ['field' => 'loan_type', 'label' => 'Jenis Pinjaman'],
                ['field' => 'loan_application', 'label' => 'Nomor Pengajuan'],
                ['field' => 'loan_amount', 'label' => 'Pokok Pinjaman', 'tipe' => 'uang'],
                ['field' => 'rate_of_interest', 'label' => 'Bunga (%)', 'tipe' => 'angka'],
                ['field' => 'monthly_repayment_amount', 'label' => 'Angsuran Bulanan', 'tipe' => 'uang'],
                ['field' => 'repayment_periods', 'label' => 'Jumlah Periode', 'tipe' => 'angka'],
                ['field' => 'repayment_start_date', 'label' => 'Mulai Angsuran', 'tipe' => 'tanggal'],
                ['field' => 'disbursement_date', 'label' => 'Tanggal Pencairan', 'tipe' => 'tanggal'],
                ['field' => 'total_payment', 'label' => 'Total Kewajiban', 'tipe' => 'uang'],
                ['field' => 'total_amount_paid', 'label' => 'Total Dibayar', 'tipe' => 'uang'],
                ['field' => 'repay_from_salary', 'label' => 'Potong dari Gaji', 'tipe' => 'centang'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'anak' => [
                ['field' => 'repayment_schedule', 'label' => 'Jadwal Angsuran', 'kolom' => [
                    ['field' => 'payment_date', 'label' => 'Tanggal', 'tipe' => 'tanggal'],
                    ['field' => 'principal_amount', 'label' => 'Pokok', 'tipe' => 'uang'],
                    ['field' => 'interest_amount', 'label' => 'Bunga', 'tipe' => 'uang'],
                    ['field' => 'total_payment', 'label' => 'Total', 'tipe' => 'uang'],
                    ['field' => 'balance_loan_amount', 'label' => 'Sisa Pinjaman', 'tipe' => 'uang'],
                ]],
            ],
        ],

        'loan-repayment' => [
            'doctype' => 'Loan Repayment',
            'label' => 'Pembayaran Pinjaman',
            'deskripsi' => 'Riwayat pembayaran angsuran, termasuk potongan otomatis dari slip gaji.',
            'peran' => null,
            'milik_karyawan' => 'applicant',
            'urut' => 'posting_date desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'against_loan', 'label' => 'Pinjaman'],
                ['field' => 'posting_date', 'label' => 'Tanggal', 'tipe' => 'waktu'],
                ['field' => 'amount_paid', 'label' => 'Jumlah Dibayar', 'tipe' => 'uang'],
                ['field' => 'repay_from_salary', 'label' => 'Dari Gaji', 'tipe' => 'centang'],
            ],
            'form' => null, // Pembayaran tercatat otomatis dari payroll / kasir ERP HPY.
            'detail' => [
                ['field' => 'against_loan', 'label' => 'Nomor Pinjaman'],
                ['field' => 'applicant', 'label' => 'Peminjam'],
                ['field' => 'loan_type', 'label' => 'Jenis Pinjaman'],
                ['field' => 'posting_date', 'label' => 'Tanggal Bayar', 'tipe' => 'waktu'],
                ['field' => 'amount_paid', 'label' => 'Jumlah Dibayar', 'tipe' => 'uang'],
                ['field' => 'principal_amount_paid', 'label' => 'Porsi Pokok', 'tipe' => 'uang'],
                ['field' => 'total_interest_paid', 'label' => 'Porsi Bunga', 'tipe' => 'uang'],
                ['field' => 'pending_principal_amount', 'label' => 'Sisa Pokok', 'tipe' => 'uang'],
                ['field' => 'repay_from_salary', 'label' => 'Potongan Slip Gaji', 'tipe' => 'centang'],
                ['field' => 'reference_number', 'label' => 'Nomor Referensi'],
            ],
        ],

        /* -----------------------------------------------------------------
         | 10. Uang Muka & Klaim Biaya (Employee Advance & Expense Claim)
         |
         | Field yang dipakai dibatasi pada field inti Employee Advance /
         | Expense Claim yang stabil sejak ERPNext v13 (tidak memakai field
         | yang baru ditambahkan di v14+, mis. repay_unclaimed_amount_from_salary
         | pada Employee Advance) agar kompatibel lintas versi v13 dan v15.
         | Modul otomatis disembunyikan bila doctype tidak tersedia di server
         | ERP aktif (lihat ModulErpService::doctypeTersedia()).
         |----------------------------------------------------------------- */

        'employee-advance' => [
            'doctype' => 'Employee Advance',
            'label' => 'Advance',
            'deskripsi' => 'Pengajuan uang muka karyawan; pencairan dan klaim/pengembalian dikelola di ERP HPY.',
            'peran' => null,
            'milik_karyawan' => 'employee',
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'purpose', 'label' => 'Keperluan'],
                ['field' => 'posting_date', 'label' => 'Tanggal', 'tipe' => 'tanggal'],
                ['field' => 'advance_amount', 'label' => 'Jumlah Diajukan', 'tipe' => 'uang'],
                ['field' => 'paid_amount', 'label' => 'Sudah Dicairkan', 'tipe' => 'uang'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'status',
                'peta' => [
                    'Draft' => ['label' => 'Draf', 'warna' => 'slate'],
                    'Unpaid' => ['label' => 'Menunggu Cair', 'warna' => 'warning'],
                    'Paid' => ['label' => 'Sudah Cair', 'warna' => 'success'],
                    'Claimed' => ['label' => 'Terklaim Penuh', 'warna' => 'success'],
                    'Partly Claimed and Returned' => ['label' => 'Sebagian Diklaim/Dikembalikan', 'warna' => 'secondary'],
                    'Returned' => ['label' => 'Dikembalikan', 'warna' => 'slate'],
                    'Cancelled' => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => null, // semua karyawan boleh mengajukan uang muka
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true],
                ['field' => 'company', 'label' => 'Perusahaan', 'tipe' => 'link', 'doctype' => 'Company', 'wajib' => true],
                ['field' => 'posting_date', 'label' => 'Tanggal Pengajuan', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'purpose', 'label' => 'Keperluan', 'tipe' => 'textarea', 'wajib' => true],
                ['field' => 'currency', 'label' => 'Mata Uang', 'tipe' => 'link', 'doctype' => 'Currency', 'wajib' => true],
                ['field' => 'exchange_rate', 'label' => 'Kurs', 'tipe' => 'angka', 'wajib' => true],
                ['field' => 'advance_amount', 'label' => 'Jumlah Diajukan', 'tipe' => 'uang', 'wajib' => true],
                ['field' => 'mode_of_payment', 'label' => 'Cara Pembayaran', 'tipe' => 'link', 'doctype' => 'Mode of Payment'],
                ['field' => 'advance_account', 'label' => 'Akun Uang Muka', 'tipe' => 'link', 'doctype' => 'Account'],
                ['field' => 'repay_unclaimed_amount_from_salary', 'label' => 'Sisa yang tidak diklaim dipotong dari gaji', 'tipe' => 'centang'],
            ],
            'bawaan' => [
                'employee' => '@employee',
                'company' => '@company',
                'currency' => '@currency',
                'exchange_rate' => 1,
                'posting_date' => '@today',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => null], // karyawan mengajukan (submit) uang muka miliknya sendiri
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => null], // hanya berlaku selagi masih draf
            ],
            'detail' => [
                ['field' => 'employee', 'label' => 'ID Karyawan'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'posting_date', 'label' => 'Tanggal Pengajuan', 'tipe' => 'tanggal'],
                ['field' => 'purpose', 'label' => 'Keperluan'],
                ['field' => 'currency', 'label' => 'Mata Uang'],
                ['field' => 'exchange_rate', 'label' => 'Kurs', 'tipe' => 'angka'],
                ['field' => 'advance_amount', 'label' => 'Jumlah Diajukan', 'tipe' => 'uang'],
                ['field' => 'paid_amount', 'label' => 'Sudah Dicairkan', 'tipe' => 'uang'],
                ['field' => 'pending_amount', 'label' => 'Belum Dicairkan', 'tipe' => 'uang'],
                ['field' => 'claimed_amount', 'label' => 'Sudah Diklaim', 'tipe' => 'uang'],
                ['field' => 'return_amount', 'label' => 'Dikembalikan', 'tipe' => 'uang'],
                ['field' => 'mode_of_payment', 'label' => 'Cara Pembayaran'],
                ['field' => 'advance_account', 'label' => 'Akun Uang Muka'],
                ['field' => 'repay_unclaimed_amount_from_salary', 'label' => 'Sisa Dipotong dari Gaji', 'tipe' => 'centang'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
                ['field' => 'amended_from', 'label' => 'Revisi Dari'],
            ],
        ],

        'expense-claim' => [
            'doctype' => 'Expense Claim',
            'label' => 'Expense',
            'deskripsi' => 'Klaim penggantian biaya karyawan (reimbursement); pembayaran dikelola di ERP HPY.',
            'peran' => null,
            'milik_karyawan' => 'employee',
            'urut' => 'modified desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'posting_date', 'label' => 'Tanggal', 'tipe' => 'tanggal'],
                ['field' => 'total_claimed_amount', 'label' => 'Total Klaim', 'tipe' => 'uang'],
                ['field' => 'total_sanctioned_amount', 'label' => 'Disetujui', 'tipe' => 'uang'],
                ['field' => 'approval_status', 'label' => 'Persetujuan', 'tipe' => 'status'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
            ],
            // Field status dipakai untuk filter & tombol aksi_status adalah approval_status
            // (persetujuan HR); kolom 'status' (Draft/Submitted/Unpaid/Paid/Cancelled, hasil
            // komputasi ERP dari docstatus & pembayaran) memakai peta yang sama di bawah ini.
            'status' => [
                'field' => 'approval_status',
                'peta' => [
                    'Draft' => ['label' => 'Draf', 'warna' => 'slate'],
                    'Approved' => ['label' => 'Disetujui', 'warna' => 'success'],
                    'Rejected' => ['label' => 'Ditolak', 'warna' => 'danger'],
                    'Submitted' => ['label' => 'Diajukan', 'warna' => 'primary'],
                    'Unpaid' => ['label' => 'Menunggu Bayar', 'warna' => 'warning'],
                    'Paid' => ['label' => 'Lunas Dibayar', 'warna' => 'success'],
                    'Cancelled' => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => null, // semua karyawan boleh mengajukan klaim biaya
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true],
                ['field' => 'company', 'label' => 'Perusahaan', 'tipe' => 'link', 'doctype' => 'Company', 'wajib' => true],
                ['field' => 'posting_date', 'label' => 'Tanggal Klaim', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'expense_approver', 'label' => 'Penyetuju Klaim', 'tipe' => 'link', 'doctype' => 'User', 'label_field' => 'full_name',
                    'filter' => [['enabled', '=', 1], ['user_type', '=', 'System User']]],
                ['field' => 'cost_center', 'label' => 'Pusat Biaya', 'tipe' => 'link', 'doctype' => 'Cost Center',
                    'filter' => [['is_group', '=', 0]]],
                ['field' => 'project', 'label' => 'Proyek', 'tipe' => 'link', 'doctype' => 'Project'],
                ['field' => 'task', 'label' => 'Tugas', 'tipe' => 'link', 'doctype' => 'Task'],
                ['field' => 'payable_account', 'label' => 'Akun Hutang', 'tipe' => 'link', 'doctype' => 'Account',
                    'filter' => [['account_type', '=', 'Payable'], ['is_group', '=', 0]]],
                ['field' => 'is_paid', 'label' => 'Sudah dibayar (langsung)', 'tipe' => 'centang'],
                ['field' => 'mode_of_payment', 'label' => 'Cara Pembayaran', 'tipe' => 'link', 'doctype' => 'Mode of Payment'],
                ['field' => 'clearance_date', 'label' => 'Tanggal Kliring', 'tipe' => 'tanggal'],
                ['field' => 'remark', 'label' => 'Catatan', 'tipe' => 'textarea'],
            ],
            'anak_form' => [
                [
                    'field' => 'expenses',
                    'label' => 'Rincian Biaya',
                    'wajib' => true,
                    'kolom' => [
                        ['field' => 'expense_date', 'label' => 'Tanggal', 'tipe' => 'tanggal', 'wajib' => true],
                        ['field' => 'expense_type', 'label' => 'Jenis Biaya', 'tipe' => 'link', 'doctype' => 'Expense Claim Type', 'wajib' => true],
                        ['field' => 'description', 'label' => 'Keterangan', 'tipe' => 'teks'],
                        ['field' => 'amount', 'label' => 'Jumlah (Rp)', 'tipe' => 'uang', 'wajib' => true],
                        ['field' => 'sanctioned_amount', 'label' => 'Disetujui (Rp)', 'tipe' => 'uang'],
                        ['field' => 'cost_center', 'label' => 'Pusat Biaya', 'tipe' => 'link', 'doctype' => 'Cost Center',
                            'filter' => [['is_group', '=', 0]]],
                    ],
                ],
                [
                    'field' => 'taxes',
                    'label' => 'Pajak & Biaya Tambahan',
                    'kolom' => [
                        ['field' => 'account_head', 'label' => 'Akun Pajak', 'tipe' => 'link', 'doctype' => 'Account',
                            'filter' => [['account_type', 'in', ['Tax', 'Chargeable', 'Expense Account']], ['is_group', '=', 0]], 'wajib' => true],
                        ['field' => 'description', 'label' => 'Keterangan', 'tipe' => 'teks'],
                        ['field' => 'rate', 'label' => 'Tarif (%)', 'tipe' => 'angka'],
                        ['field' => 'tax_amount', 'label' => 'Jumlah Pajak (Rp)', 'tipe' => 'uang'],
                    ],
                ],
                [
                    'field' => 'advances',
                    'label' => 'Uang Muka Terkait (Advance)',
                    'kolom' => [
                        ['field' => 'employee_advance', 'label' => 'Nomor Advance', 'tipe' => 'link', 'doctype' => 'Employee Advance',
                            'label_field' => 'purpose', 'filter' => [['docstatus', '=', 1], ['status', 'in', ['Paid', 'Partly Claimed and Returned']]], 'wajib' => true],
                        ['field' => 'posting_date', 'label' => 'Tanggal Advance', 'tipe' => 'tanggal'],
                        ['field' => 'advance_paid', 'label' => 'Sudah Dicairkan', 'tipe' => 'uang'],
                        ['field' => 'unclaimed_amount', 'label' => 'Belum Diklaim', 'tipe' => 'uang'],
                        ['field' => 'allocated_amount', 'label' => 'Dialokasikan (Rp)', 'tipe' => 'uang', 'wajib' => true],
                    ],
                ],
            ],
            'bawaan' => [
                'employee' => '@employee',
                'company' => '@company',
                'currency' => '@currency',
                'exchange_rate' => 1,
                'posting_date' => '@today',
                'approval_status' => 'Draft',
            ],
            'aksi_status' => [
                'peran' => ['hr_manager'],
                'dari' => ['Draft'],
                'pilihan' => ['Approved' => 'Setujui', 'Rejected' => 'Tolak'],
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => null], // karyawan mengajukan (submit) klaim miliknya sendiri
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => null], // hanya berlaku selagi masih draf
            ],
            'detail' => [
                ['field' => 'employee', 'label' => 'ID Karyawan'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'posting_date', 'label' => 'Tanggal Klaim', 'tipe' => 'tanggal'],
                ['field' => 'expense_approver', 'label' => 'Penyetuju Klaim'],
                ['field' => 'approval_status', 'label' => 'Persetujuan', 'tipe' => 'status'],
                ['field' => 'status', 'label' => 'Status', 'tipe' => 'status'],
                ['field' => 'total_claimed_amount', 'label' => 'Total Diklaim', 'tipe' => 'uang'],
                ['field' => 'total_sanctioned_amount', 'label' => 'Total Disetujui', 'tipe' => 'uang'],
                ['field' => 'total_taxes_and_charges', 'label' => 'Total Pajak & Biaya', 'tipe' => 'uang'],
                ['field' => 'total_advance_amount', 'label' => 'Total Uang Muka', 'tipe' => 'uang'],
                ['field' => 'grand_total', 'label' => 'Total Akhir', 'tipe' => 'uang'],
                ['field' => 'total_amount_reimbursed', 'label' => 'Total Dibayarkan', 'tipe' => 'uang'],
                ['field' => 'is_paid', 'label' => 'Sudah Dibayar Langsung', 'tipe' => 'centang'],
                ['field' => 'mode_of_payment', 'label' => 'Cara Pembayaran'],
                ['field' => 'clearance_date', 'label' => 'Tanggal Kliring', 'tipe' => 'tanggal'],
                ['field' => 'payable_account', 'label' => 'Akun Hutang'],
                ['field' => 'cost_center', 'label' => 'Pusat Biaya'],
                ['field' => 'project', 'label' => 'Proyek'],
                ['field' => 'task', 'label' => 'Tugas'],
                ['field' => 'remark', 'label' => 'Catatan'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
                ['field' => 'amended_from', 'label' => 'Revisi Dari'],
            ],
            'anak' => [
                ['field' => 'expenses', 'label' => 'Rincian Biaya', 'kolom' => [
                    ['field' => 'expense_date', 'label' => 'Tanggal', 'tipe' => 'tanggal'],
                    ['field' => 'expense_type', 'label' => 'Jenis Biaya'],
                    ['field' => 'description', 'label' => 'Keterangan'],
                    ['field' => 'amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                    ['field' => 'sanctioned_amount', 'label' => 'Disetujui', 'tipe' => 'uang'],
                    ['field' => 'cost_center', 'label' => 'Pusat Biaya'],
                ]],
                ['field' => 'taxes', 'label' => 'Pajak & Biaya Tambahan', 'kolom' => [
                    ['field' => 'account_head', 'label' => 'Akun Pajak'],
                    ['field' => 'description', 'label' => 'Keterangan'],
                    ['field' => 'rate', 'label' => 'Tarif', 'tipe' => 'persen'],
                    ['field' => 'tax_amount', 'label' => 'Jumlah Pajak', 'tipe' => 'uang'],
                    ['field' => 'total', 'label' => 'Total', 'tipe' => 'uang'],
                ]],
                ['field' => 'advances', 'label' => 'Uang Muka Terkait (Advance)', 'kolom' => [
                    ['field' => 'employee_advance', 'label' => 'Nomor Advance'],
                    ['field' => 'posting_date', 'label' => 'Tanggal Advance', 'tipe' => 'tanggal'],
                    ['field' => 'advance_paid', 'label' => 'Sudah Dicairkan', 'tipe' => 'uang'],
                    ['field' => 'unclaimed_amount', 'label' => 'Belum Diklaim', 'tipe' => 'uang'],
                    ['field' => 'allocated_amount', 'label' => 'Dialokasikan', 'tipe' => 'uang'],
                ]],
            ],
        ],

        /* -----------------------------------------------------------------
         | 10b. Alokasi Cuti (Leave Allocation)
         |
         | Tidak masuk grup menu; formulirnya disisipkan pada halaman
         | Alokasi Cuti (resources/views/hr/leave-allocation/index.blade.php)
         | dan halaman rinciannya dipakai untuk mengajukan/membatalkan.
         |----------------------------------------------------------------- */

        'leave-allocation' => [
            'doctype' => 'Leave Allocation',
            'label' => 'Alokasi Cuti',
            'deskripsi' => 'Jatah cuti per karyawan dan jenis cuti; alokasi berlaku setelah diajukan (submit).',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => 'employee',
            'lingkup_bawaan' => 'semua',
            'urut' => 'from_date desc, employee_name asc',
            'tampil_docstatus' => true,
            'buka_detail_setelah_buat' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'leave_type', 'label' => 'Jenis Cuti'],
                ['field' => 'from_date', 'label' => 'Mulai', 'tipe' => 'tanggal'],
                ['field' => 'to_date', 'label' => 'Selesai', 'tipe' => 'tanggal'],
                ['field' => 'total_leaves_allocated', 'label' => 'Total Alokasi', 'tipe' => 'angka'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Berlaku', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true,
                    'filter' => [['status', '=', 'Active']]],
                ['field' => 'leave_type', 'label' => 'Jenis Cuti', 'tipe' => 'link', 'doctype' => 'Leave Type', 'wajib' => true],
                ['field' => 'company', 'label' => 'Perusahaan', 'tipe' => 'link', 'doctype' => 'Company', 'wajib' => true],
                ['field' => 'leave_period', 'label' => 'Periode Cuti', 'tipe' => 'link', 'doctype' => 'Leave Period',
                    'bantuan' => 'Opsional; isi Mulai dan Selesai sesuai periode ini.'],
                ['field' => 'from_date', 'label' => 'Berlaku Mulai', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'to_date', 'label' => 'Berlaku Sampai', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'new_leaves_allocated', 'label' => 'Jumlah Alokasi Baru (hari)', 'tipe' => 'angka', 'wajib' => true],
                ['field' => 'carry_forward', 'label' => 'Bawa sisa cuti periode sebelumnya (carry forward)', 'tipe' => 'centang',
                    'bantuan' => 'Jenis cuti harus mengizinkan carry forward; jumlah bawaan dihitung ERP saat disimpan.'],
                ['field' => 'description', 'label' => 'Keterangan', 'tipe' => 'textarea'],
            ],
            'bawaan' => [
                'company' => '@company',
                'from_date' => '@today',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager', 'hr_user']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager', 'hr_user']], // hanya selagi draf
            ],
            'detail' => [
                ['field' => 'employee', 'label' => 'ID Karyawan'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'leave_type', 'label' => 'Jenis Cuti'],
                ['field' => 'leave_period', 'label' => 'Periode Cuti'],
                ['field' => 'from_date', 'label' => 'Berlaku Mulai', 'tipe' => 'tanggal'],
                ['field' => 'to_date', 'label' => 'Berlaku Sampai', 'tipe' => 'tanggal'],
                ['field' => 'new_leaves_allocated', 'label' => 'Alokasi Baru (hari)', 'tipe' => 'angka'],
                ['field' => 'carry_forward', 'label' => 'Bawa Sisa Periode Lalu', 'tipe' => 'centang'],
                ['field' => 'carry_forwarded_leaves_count', 'label' => 'Jumlah Bawaan (hari)', 'tipe' => 'angka'],
                ['field' => 'total_leaves_allocated', 'label' => 'Total Alokasi (hari)', 'tipe' => 'angka'],
                ['field' => 'unused_leaves', 'label' => 'Sisa Belum Terpakai (hari)', 'tipe' => 'angka'],
                ['field' => 'leave_policy', 'label' => 'Kebijakan Cuti'],
                ['field' => 'leave_policy_assignment', 'label' => 'Penetapan Kebijakan'],
                ['field' => 'description', 'label' => 'Keterangan'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
                ['field' => 'amended_from', 'label' => 'Revisi Dari'],
            ],
        ],

        /* -----------------------------------------------------------------
         | 11. Penggajian (Payroll)
         |
         | Alur baku ERPNext:
         |  Komponen Gaji -> Struktur Gaji (submit) -> Penetapan Struktur Gaji
         |  per karyawan (submit) -> Payroll Entry: Ambil Karyawan -> submit ->
         |  Buat Slip Gaji -> Ajukan Slip Gaji -> Jurnal Pembayaran.
         |
         | Kunci tambahan yang dipakai modul payroll:
         |  - aksi_dokumen  : ajukan/batalkan/hapus + peran yang boleh.
         |  - aksi_metode   : tombol metode server dokumen (run_doc_method).
         |  - ubah_peran    : peran yang boleh mengubah dokumen draf.
         |  - terkait       : modul lain yang merujuk ke dokumen ini.
         |  - hanya_baru    : field hanya tampil saat membuat (mis. nama Prompt).
         |  - filter        : filter opsi field link.
         |  - tampil_docstatus, tautan_detail, petunjuk_form, petunjuk_detail.
         |----------------------------------------------------------------- */

        'payroll-entry' => [
            'doctype' => 'Payroll Entry',
            'label' => 'Proses Payroll',
            'deskripsi' => 'Proses penggajian massal per periode: ambil karyawan, buat slip gaji, ajukan, lalu buat jurnal pembayaran.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'start_date desc',
            'tampil_docstatus' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'start_date', 'label' => 'Mulai', 'tipe' => 'tanggal'],
                ['field' => 'end_date', 'label' => 'Selesai', 'tipe' => 'tanggal'],
                ['field' => 'posting_date', 'label' => 'Tanggal Posting', 'tipe' => 'tanggal'],
                ['field' => 'number_of_employees', 'label' => 'Jml Karyawan', 'tipe' => 'angka'],
                ['field' => 'salary_slips_created', 'label' => 'Slip Dibuat', 'tipe' => 'centang'],
                ['field' => 'salary_slips_submitted', 'label' => 'Slip Diajukan', 'tipe' => 'centang'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Diajukan', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'buka_detail_setelah_buat' => true,
            'petunjuk_form' => 'Setelah disimpan, buka detail lalu klik "Ambil Daftar Karyawan" untuk menarik karyawan yang memiliki Penetapan Struktur Gaji aktif pada periode ini.',
            'form' => [
                ['field' => 'posting_date', 'label' => 'Tanggal Posting', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'payroll_frequency', 'label' => 'Frekuensi Payroll', 'tipe' => 'pilih', 'wajib' => true, 'bawaan' => 'Monthly', 'pilihan' => [
                    'Monthly' => 'Bulanan', 'Fortnightly' => 'Dua mingguan', 'Bimonthly' => 'Dua bulanan', 'Weekly' => 'Mingguan', 'Daily' => 'Harian',
                ]],
                ['field' => 'start_date', 'label' => 'Periode Mulai', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'end_date', 'label' => 'Periode Selesai', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'payroll_payable_account', 'label' => 'Akun Hutang Gaji', 'tipe' => 'link', 'doctype' => 'Account', 'wajib' => true,
                    'filter' => [['root_type', '=', 'Liability'], ['is_group', '=', 0]]],
                ['field' => 'cost_center', 'label' => 'Pusat Biaya', 'tipe' => 'link', 'doctype' => 'Cost Center', 'wajib' => true,
                    'filter' => [['is_group', '=', 0]]],
                ['field' => 'department', 'label' => 'Batasi Departemen', 'tipe' => 'link', 'doctype' => 'Department'],
                ['field' => 'designation', 'label' => 'Batasi Jabatan', 'tipe' => 'link', 'doctype' => 'Designation'],
                ['field' => 'branch', 'label' => 'Batasi Cabang', 'tipe' => 'link', 'doctype' => 'Branch'],
                ['field' => 'validate_attendance', 'label' => 'Validasi kehadiran sebelum ambil karyawan', 'tipe' => 'centang'],
            ],
            'bawaan' => [
                'company' => '@company',
                'currency' => '@currency',
                'exchange_rate' => 1,
                'posting_date' => '@today',
                'payroll_payable_account' => '@company.default_payroll_payable_account',
                'cost_center' => '@company.cost_center',
            ],
            'aksi_metode' => [
                [
                    'metode' => 'fill_employee_details',
                    'label' => 'Ambil Daftar Karyawan',
                    'gaya' => 'btn-secondary',
                    'peran' => ['hr_manager', 'hr_user'],
                    'syarat' => [['field' => 'docstatus', 'nilai' => 0]],
                    'simpan_field' => ['employees', 'number_of_employees'],
                    'konfirmasi' => 'Tarik daftar karyawan yang memiliki Penetapan Struktur Gaji aktif pada periode ini? Daftar lama akan diganti.',
                    'sukses' => 'Daftar karyawan berhasil diperbarui. Periksa lalu ajukan (submit) Payroll Entry ini.',
                ],
                [
                    'metode' => 'create_salary_slips',
                    'label' => 'Buat Slip Gaji',
                    'gaya' => 'btn-primary',
                    'peran' => ['hr_manager', 'hr_user'],
                    'syarat' => [['field' => 'docstatus', 'nilai' => 1], ['field' => 'salary_slips_created', 'nilai' => 0]],
                    'konfirmasi' => 'Buat slip gaji (draf) untuk seluruh karyawan pada Payroll Entry ini?',
                    'sukses' => 'Slip gaji sedang/selesai dibuat. Bila jumlah karyawan besar, ERP memprosesnya di latar belakang; muat ulang halaman ini beberapa saat lagi.',
                ],
                [
                    'metode' => 'submit_salary_slips',
                    'label' => 'Ajukan Semua Slip Gaji',
                    'gaya' => 'btn-primary',
                    'peran' => ['hr_manager'],
                    'syarat' => [['field' => 'docstatus', 'nilai' => 1], ['field' => 'salary_slips_created', 'nilai' => 1], ['field' => 'salary_slips_submitted', 'nilai' => 0]],
                    'konfirmasi' => 'Ajukan (submit) seluruh slip gaji draf pada Payroll Entry ini? Slip yang sudah diajukan tidak dapat diubah.',
                    'sukses' => 'Slip gaji sedang/selesai diajukan. Bila jumlah karyawan besar, ERP memprosesnya di latar belakang.',
                ],
            ],
            // Pembayaran gaji: komponen hr.payroll-bayar (Journal Entry disusun portal, lintas versi ERP).
            'komponen_detail' => ['hr.payroll-bayar'],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'petunjuk_detail' => 'Urutan: (1) Ambil Daftar Karyawan → (2) Ajukan (submit) → (3) Buat Slip Gaji → (4) Ajukan Semua Slip Gaji → (5) Bayarkan (jurnal kas/bank langsung diajukan).',
            'detail' => [
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'posting_date', 'label' => 'Tanggal Posting', 'tipe' => 'tanggal'],
                ['field' => 'payroll_frequency', 'label' => 'Frekuensi'],
                ['field' => 'start_date', 'label' => 'Periode Mulai', 'tipe' => 'tanggal'],
                ['field' => 'end_date', 'label' => 'Periode Selesai', 'tipe' => 'tanggal'],
                ['field' => 'number_of_employees', 'label' => 'Jumlah Karyawan', 'tipe' => 'angka'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'designation', 'label' => 'Jabatan'],
                ['field' => 'branch', 'label' => 'Cabang'],
                ['field' => 'payroll_payable_account', 'label' => 'Akun Hutang Gaji'],
                ['field' => 'cost_center', 'label' => 'Pusat Biaya'],
                ['field' => 'validate_attendance', 'label' => 'Validasi Kehadiran', 'tipe' => 'centang'],
                ['field' => 'salary_slips_created', 'label' => 'Slip Gaji Sudah Dibuat', 'tipe' => 'centang'],
                ['field' => 'salary_slips_submitted', 'label' => 'Slip Gaji Sudah Diajukan', 'tipe' => 'centang'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
            ],
            'anak' => [
                ['field' => 'employees', 'label' => 'Daftar Karyawan', 'kolom' => [
                    ['field' => 'employee', 'label' => 'ID Karyawan'],
                    ['field' => 'employee_name', 'label' => 'Nama'],
                    ['field' => 'department', 'label' => 'Departemen'],
                    ['field' => 'designation', 'label' => 'Jabatan'],
                ]],
            ],
            'terkait' => [
                ['modul' => 'salary-slip', 'field' => 'payroll_entry', 'label' => 'Slip Gaji pada Payroll Entry ini', 'batas' => 200],
            ],
        ],

        'salary-slip' => [
            'doctype' => 'Salary Slip',
            'label' => 'Slip Gaji',
            'deskripsi' => 'Seluruh slip gaji karyawan; buat slip perorangan, ajukan, atau batalkan.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => 'employee',
            'lingkup_bawaan' => 'semua',
            'urut' => 'start_date desc, employee_name asc',
            'tampil_docstatus' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'start_date', 'label' => 'Mulai', 'tipe' => 'tanggal'],
                ['field' => 'end_date', 'label' => 'Selesai', 'tipe' => 'tanggal'],
                ['field' => 'gross_pay', 'label' => 'Gaji Kotor', 'tipe' => 'uang'],
                ['field' => 'total_deduction', 'label' => 'Potongan', 'tipe' => 'uang'],
                ['field' => 'net_pay', 'label' => 'Gaji Bersih', 'tipe' => 'uang'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Diajukan', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'petunjuk_form' => 'Komponen pendapatan/potongan dihitung otomatis oleh ERP dari Penetapan Struktur Gaji karyawan yang aktif pada periode tersebut.',
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true,
                    'filter' => [['status', '=', 'Active']]],
                ['field' => 'payroll_frequency', 'label' => 'Frekuensi Payroll', 'tipe' => 'pilih', 'bawaan' => 'Monthly', 'pilihan' => [
                    'Monthly' => 'Bulanan', 'Fortnightly' => 'Dua mingguan', 'Bimonthly' => 'Dua bulanan', 'Weekly' => 'Mingguan', 'Daily' => 'Harian',
                ]],
                ['field' => 'start_date', 'label' => 'Periode Mulai', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'end_date', 'label' => 'Periode Selesai', 'tipe' => 'tanggal', 'bantuan' => 'Kosongkan agar dihitung dari frekuensi payroll.'],
                ['field' => 'posting_date', 'label' => 'Tanggal Posting', 'tipe' => 'tanggal', 'wajib' => true],
            ],
            'bawaan' => [
                'company' => '@company',
                'currency' => '@currency',
                'exchange_rate' => 1,
                'posting_date' => '@today',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'tautan_detail' => [
                ['route' => 'salary-slip.unduh', 'label' => 'Cetak', 'query' => ['cetak' => 1], 'baru' => true, 'peran' => ['hr_manager', 'hr_user']],
                ['route' => 'salary-slip.unduh', 'label' => 'Unduh PDF', 'peran' => ['hr_manager', 'hr_user']],
            ],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'employee', 'label' => 'ID Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'designation', 'label' => 'Jabatan'],
                ['field' => 'start_date', 'label' => 'Periode Mulai', 'tipe' => 'tanggal'],
                ['field' => 'end_date', 'label' => 'Periode Selesai', 'tipe' => 'tanggal'],
                ['field' => 'posting_date', 'label' => 'Tanggal Posting', 'tipe' => 'tanggal'],
                ['field' => 'salary_structure', 'label' => 'Struktur Gaji'],
                ['field' => 'payroll_entry', 'label' => 'Payroll Entry'],
                ['field' => 'total_working_days', 'label' => 'Hari Kerja', 'tipe' => 'angka'],
                ['field' => 'payment_days', 'label' => 'Hari Dibayar', 'tipe' => 'angka'],
                ['field' => 'leave_without_pay', 'label' => 'Cuti Tanpa Gaji (hari)', 'tipe' => 'angka'],
                ['field' => 'absent_days', 'label' => 'Tidak Hadir (hari)', 'tipe' => 'angka'],
                ['field' => 'gross_pay', 'label' => 'Gaji Kotor', 'tipe' => 'uang'],
                ['field' => 'total_deduction', 'label' => 'Total Potongan', 'tipe' => 'uang'],
                ['field' => 'total_loan_repayment', 'label' => 'Angsuran Pinjaman', 'tipe' => 'uang'],
                ['field' => 'net_pay', 'label' => 'Gaji Bersih', 'tipe' => 'uang'],
                ['field' => 'rounded_total', 'label' => 'Dibulatkan', 'tipe' => 'uang'],
                ['field' => 'total_in_words', 'label' => 'Terbilang'],
                ['field' => 'bank_name', 'label' => 'Bank'],
                ['field' => 'bank_account_no', 'label' => 'Nomor Rekening'],
                ['field' => 'journal_entry', 'label' => 'Jurnal Pembayaran'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
            ],
            'anak' => [
                ['field' => 'earnings', 'label' => 'Pendapatan', 'kolom' => [
                    ['field' => 'salary_component', 'label' => 'Komponen'],
                    ['field' => 'abbr', 'label' => 'Singkatan'],
                    ['field' => 'default_amount', 'label' => 'Nilai Struktur', 'tipe' => 'uang'],
                    ['field' => 'additional_amount', 'label' => 'Tambahan', 'tipe' => 'uang'],
                    ['field' => 'amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                ]],
                ['field' => 'deductions', 'label' => 'Potongan', 'kolom' => [
                    ['field' => 'salary_component', 'label' => 'Komponen'],
                    ['field' => 'abbr', 'label' => 'Singkatan'],
                    ['field' => 'default_amount', 'label' => 'Nilai Struktur', 'tipe' => 'uang'],
                    ['field' => 'amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                ]],
                ['field' => 'loans', 'label' => 'Angsuran Pinjaman', 'kolom' => [
                    ['field' => 'loan', 'label' => 'Pinjaman'],
                    ['field' => 'principal_amount', 'label' => 'Pokok', 'tipe' => 'uang'],
                    ['field' => 'interest_amount', 'label' => 'Bunga', 'tipe' => 'uang'],
                    ['field' => 'total_payment', 'label' => 'Total', 'tipe' => 'uang'],
                ]],
            ],
        ],

        'salary-structure' => [
            'doctype' => 'Salary Structure',
            'label' => 'Struktur Gaji',
            'deskripsi' => 'Susunan komponen pendapatan dan potongan; harus diajukan (submit) sebelum ditetapkan ke karyawan.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'modified desc',
            'tampil_docstatus' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nama Struktur'],
                ['field' => 'payroll_frequency', 'label' => 'Frekuensi'],
                ['field' => 'currency', 'label' => 'Mata Uang'],
                ['field' => 'is_active', 'label' => 'Aktif'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Diajukan', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'buka_detail_setelah_buat' => true,
            'petunjuk_form' => 'Rumus memakai singkatan komponen, mis. "base * 0.1" atau "B * 0.02". Variabel "base" dan "variable" berasal dari Penetapan Struktur Gaji.',
            'form' => [
                ['field' => 'name', 'label' => 'Nama Struktur', 'tipe' => 'teks', 'wajib' => true, 'hanya_baru' => true],
                ['field' => 'payroll_frequency', 'label' => 'Frekuensi Payroll', 'tipe' => 'pilih', 'wajib' => true, 'bawaan' => 'Monthly', 'pilihan' => [
                    'Monthly' => 'Bulanan', 'Fortnightly' => 'Dua mingguan', 'Bimonthly' => 'Dua bulanan', 'Weekly' => 'Mingguan', 'Daily' => 'Harian',
                ]],
                ['field' => 'is_active', 'label' => 'Aktif', 'tipe' => 'pilih', 'wajib' => true, 'bawaan' => 'Yes', 'pilihan' => ['Yes' => 'Ya', 'No' => 'Tidak']],
                ['field' => 'mode_of_payment', 'label' => 'Cara Pembayaran', 'tipe' => 'link', 'doctype' => 'Mode of Payment'],
                ['field' => 'payment_account', 'label' => 'Akun Pembayaran', 'tipe' => 'link', 'doctype' => 'Account',
                    'filter' => [['account_type', 'in', ['Bank', 'Cash']], ['is_group', '=', 0]]],
                ['field' => 'leave_encashment_amount_per_day', 'label' => 'Nilai Pencairan Cuti per Hari (Rp)', 'tipe' => 'uang'],
                ['field' => 'max_benefits', 'label' => 'Maks. Tunjangan Fleksibel (Rp)', 'tipe' => 'uang'],
            ],
            'anak_form' => [
                [
                    'field' => 'earnings',
                    'label' => 'Komponen Pendapatan',
                    'wajib' => true,
                    'kolom' => [
                        ['field' => 'salary_component', 'label' => 'Komponen', 'tipe' => 'link', 'doctype' => 'Salary Component', 'wajib' => true, 'filter' => [['type', '=', 'Earning']]],
                        ['field' => 'amount', 'label' => 'Jumlah (Rp)', 'tipe' => 'uang'],
                        ['field' => 'amount_based_on_formula', 'label' => 'Rumus?', 'tipe' => 'centang'],
                        ['field' => 'formula', 'label' => 'Rumus', 'tipe' => 'kode', 'lebar' => 'w-48', 'placeholder' => 'base * 0.1'],
                        ['field' => 'condition', 'label' => 'Syarat', 'tipe' => 'kode', 'lebar' => 'w-40', 'placeholder' => 'base > 0'],
                    ],
                ],
                [
                    'field' => 'deductions',
                    'label' => 'Komponen Potongan',
                    'kolom' => [
                        ['field' => 'salary_component', 'label' => 'Komponen', 'tipe' => 'link', 'doctype' => 'Salary Component', 'wajib' => true, 'filter' => [['type', '=', 'Deduction']]],
                        ['field' => 'amount', 'label' => 'Jumlah (Rp)', 'tipe' => 'uang'],
                        ['field' => 'amount_based_on_formula', 'label' => 'Rumus?', 'tipe' => 'centang'],
                        ['field' => 'formula', 'label' => 'Rumus', 'tipe' => 'kode', 'lebar' => 'w-48', 'placeholder' => 'gross_pay * 0.02'],
                        ['field' => 'condition', 'label' => 'Syarat', 'tipe' => 'kode', 'lebar' => 'w-40'],
                    ],
                ],
            ],
            'bawaan' => [
                'company' => '@company',
                'currency' => '@currency',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'detail' => [
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'payroll_frequency', 'label' => 'Frekuensi'],
                ['field' => 'currency', 'label' => 'Mata Uang'],
                ['field' => 'is_active', 'label' => 'Aktif'],
                ['field' => 'mode_of_payment', 'label' => 'Cara Pembayaran'],
                ['field' => 'leave_encashment_amount_per_day', 'label' => 'Pencairan Cuti per Hari', 'tipe' => 'uang'],
                ['field' => 'max_benefits', 'label' => 'Maks. Tunjangan Fleksibel', 'tipe' => 'uang'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
            ],
            'anak' => [
                ['field' => 'earnings', 'label' => 'Komponen Pendapatan', 'kolom' => [
                    ['field' => 'salary_component', 'label' => 'Komponen'],
                    ['field' => 'abbr', 'label' => 'Singkatan'],
                    ['field' => 'amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                    ['field' => 'amount_based_on_formula', 'label' => 'Rumus?', 'tipe' => 'centang'],
                    ['field' => 'formula', 'label' => 'Rumus', 'tipe' => 'kode'],
                    ['field' => 'condition', 'label' => 'Syarat', 'tipe' => 'kode'],
                ]],
                ['field' => 'deductions', 'label' => 'Komponen Potongan', 'kolom' => [
                    ['field' => 'salary_component', 'label' => 'Komponen'],
                    ['field' => 'abbr', 'label' => 'Singkatan'],
                    ['field' => 'amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                    ['field' => 'amount_based_on_formula', 'label' => 'Rumus?', 'tipe' => 'centang'],
                    ['field' => 'formula', 'label' => 'Rumus', 'tipe' => 'kode'],
                    ['field' => 'condition', 'label' => 'Syarat', 'tipe' => 'kode'],
                ]],
            ],
            'terkait' => [
                ['modul' => 'salary-structure-assignment', 'field' => 'salary_structure', 'label' => 'Penetapan ke Karyawan'],
            ],
        ],

        'salary-structure-assignment' => [
            'doctype' => 'Salary Structure Assignment',
            'label' => 'Penetapan Struktur Gaji',
            'deskripsi' => 'Menetapkan struktur gaji, gaji pokok (base), dan variabel untuk tiap karyawan mulai tanggal tertentu.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => 'employee',
            'lingkup_bawaan' => 'semua',
            'urut' => 'from_date desc',
            'tampil_docstatus' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'salary_structure', 'label' => 'Struktur Gaji'],
                ['field' => 'from_date', 'label' => 'Berlaku Sejak', 'tipe' => 'tanggal'],
                ['field' => 'base', 'label' => 'Gaji Pokok', 'tipe' => 'uang'],
                ['field' => 'variable', 'label' => 'Variabel', 'tipe' => 'uang'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Diajukan', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true,
                    'filter' => [['status', '=', 'Active']]],
                ['field' => 'salary_structure', 'label' => 'Struktur Gaji', 'tipe' => 'link', 'doctype' => 'Salary Structure', 'wajib' => true,
                    'filter' => [['docstatus', '=', 1], ['is_active', '=', 'Yes']]],
                ['field' => 'from_date', 'label' => 'Berlaku Sejak', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'base', 'label' => 'Gaji Pokok / Base (Rp)', 'tipe' => 'uang'],
                ['field' => 'variable', 'label' => 'Variabel (Rp)', 'tipe' => 'uang'],
                ['field' => 'income_tax_slab', 'label' => 'Lapisan Pajak Penghasilan', 'tipe' => 'link', 'doctype' => 'Income Tax Slab',
                    'filter' => [['docstatus', '=', 1], ['disabled', '=', 0]]],
                ['field' => 'payroll_payable_account', 'label' => 'Akun Hutang Gaji', 'tipe' => 'link', 'doctype' => 'Account',
                    'filter' => [['root_type', '=', 'Liability'], ['is_group', '=', 0]]],
            ],
            'bawaan' => [
                'company' => '@company',
                'currency' => '@currency',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'employee', 'label' => 'ID Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'designation', 'label' => 'Jabatan'],
                ['field' => 'salary_structure', 'label' => 'Struktur Gaji'],
                ['field' => 'from_date', 'label' => 'Berlaku Sejak', 'tipe' => 'tanggal'],
                ['field' => 'base', 'label' => 'Gaji Pokok (Base)', 'tipe' => 'uang'],
                ['field' => 'variable', 'label' => 'Variabel', 'tipe' => 'uang'],
                ['field' => 'income_tax_slab', 'label' => 'Lapisan Pajak'],
                ['field' => 'payroll_payable_account', 'label' => 'Akun Hutang Gaji'],
                ['field' => 'currency', 'label' => 'Mata Uang'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
            ],
        ],

        'salary-component' => [
            'doctype' => 'Salary Component',
            'label' => 'Komponen Gaji',
            'deskripsi' => 'Master komponen pendapatan dan potongan (gaji pokok, tunjangan, BPJS, PPh 21, dsb.).',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'type asc, name asc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Komponen'],
                ['field' => 'salary_component_abbr', 'label' => 'Singkatan'],
                ['field' => 'type', 'label' => 'Jenis', 'tipe' => 'status'],
                ['field' => 'depends_on_payment_days', 'label' => 'Prorata Hari Kerja', 'tipe' => 'centang'],
                ['field' => 'amount_based_on_formula', 'label' => 'Rumus', 'tipe' => 'centang'],
                ['field' => 'disabled', 'label' => 'Nonaktif', 'tipe' => 'centang'],
            ],
            'status' => [
                'field' => 'type',
                'peta' => [
                    'Earning' => ['label' => 'Pendapatan', 'warna' => 'success'],
                    'Deduction' => ['label' => 'Potongan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'salary_component', 'label' => 'Nama Komponen', 'tipe' => 'teks', 'wajib' => true, 'hanya_baru' => true],
                ['field' => 'salary_component_abbr', 'label' => 'Singkatan', 'tipe' => 'teks', 'wajib' => true, 'bantuan' => 'Dipakai dalam rumus, mis. B untuk Basic.'],
                ['field' => 'type', 'label' => 'Jenis', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => ['Earning' => 'Pendapatan', 'Deduction' => 'Potongan']],
                ['field' => 'description', 'label' => 'Keterangan', 'tipe' => 'textarea'],
                ['field' => 'depends_on_payment_days', 'label' => 'Prorata sesuai hari dibayar', 'tipe' => 'centang', 'bawaan' => true],
                ['field' => 'is_tax_applicable', 'label' => 'Kena pajak (pendapatan)', 'tipe' => 'centang', 'bawaan' => true],
                ['field' => 'is_income_tax_component', 'label' => 'Komponen pajak penghasilan (potongan)', 'tipe' => 'centang'],
                ['field' => 'variable_based_on_taxable_salary', 'label' => 'Dihitung dari lapisan pajak (potongan)', 'tipe' => 'centang'],
                ['field' => 'round_to_the_nearest_integer', 'label' => 'Bulatkan ke bilangan bulat', 'tipe' => 'centang'],
                ['field' => 'statistical_component', 'label' => 'Komponen statistik (tidak dibayar)', 'tipe' => 'centang'],
                ['field' => 'do_not_include_in_total', 'label' => 'Tidak dihitung dalam total', 'tipe' => 'centang'],
                ['field' => 'disabled', 'label' => 'Nonaktif', 'tipe' => 'centang'],
                ['field' => 'amount_based_on_formula', 'label' => 'Nilai bawaan memakai rumus', 'tipe' => 'centang'],
                ['field' => 'amount', 'label' => 'Nilai Bawaan (Rp)', 'tipe' => 'uang'],
                ['field' => 'formula', 'label' => 'Rumus Bawaan', 'tipe' => 'kode', 'bantuan' => 'Contoh: base * 0.05'],
                ['field' => 'condition', 'label' => 'Syarat Bawaan', 'tipe' => 'kode', 'bantuan' => 'Contoh: base > 5000000'],
            ],
            'bawaan' => [],
            'aksi_dokumen' => [
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'detail' => [
                ['field' => 'salary_component_abbr', 'label' => 'Singkatan'],
                ['field' => 'type', 'label' => 'Jenis', 'tipe' => 'status'],
                ['field' => 'description', 'label' => 'Keterangan'],
                ['field' => 'depends_on_payment_days', 'label' => 'Prorata Hari Dibayar', 'tipe' => 'centang'],
                ['field' => 'is_tax_applicable', 'label' => 'Kena Pajak', 'tipe' => 'centang'],
                ['field' => 'is_income_tax_component', 'label' => 'Komponen PPh', 'tipe' => 'centang'],
                ['field' => 'variable_based_on_taxable_salary', 'label' => 'Dari Lapisan Pajak', 'tipe' => 'centang'],
                ['field' => 'round_to_the_nearest_integer', 'label' => 'Dibulatkan', 'tipe' => 'centang'],
                ['field' => 'statistical_component', 'label' => 'Statistik', 'tipe' => 'centang'],
                ['field' => 'do_not_include_in_total', 'label' => 'Tidak Masuk Total', 'tipe' => 'centang'],
                ['field' => 'disabled', 'label' => 'Nonaktif', 'tipe' => 'centang'],
                ['field' => 'amount_based_on_formula', 'label' => 'Pakai Rumus', 'tipe' => 'centang'],
                ['field' => 'amount', 'label' => 'Nilai Bawaan', 'tipe' => 'uang'],
                ['field' => 'formula', 'label' => 'Rumus', 'tipe' => 'kode'],
                ['field' => 'condition', 'label' => 'Syarat', 'tipe' => 'kode'],
            ],
            'anak' => [
                ['field' => 'accounts', 'label' => 'Akun Akuntansi per Perusahaan', 'kolom' => [
                    ['field' => 'company', 'label' => 'Perusahaan'],
                    ['field' => 'account', 'label' => 'Akun'],
                ]],
            ],
        ],

        'additional-salary' => [
            'doctype' => 'Additional Salary',
            'label' => 'Gaji Tambahan',
            'deskripsi' => 'Pendapatan atau potongan tambahan sekali/berulang untuk karyawan tertentu; masuk ke slip gaji pada tanggal payroll.',
            'peran' => null,
            'milik_karyawan' => 'employee',
            'urut' => 'payroll_date desc',
            'tampil_docstatus' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'salary_component', 'label' => 'Komponen'],
                ['field' => 'type', 'label' => 'Jenis'],
                ['field' => 'amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                ['field' => 'payroll_date', 'label' => 'Tanggal Payroll', 'tipe' => 'tanggal'],
                ['field' => 'is_recurring', 'label' => 'Berulang', 'tipe' => 'centang'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Diajukan', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true,
                    'filter' => [['status', '=', 'Active']]],
                ['field' => 'salary_component', 'label' => 'Komponen Gaji', 'tipe' => 'link', 'doctype' => 'Salary Component', 'wajib' => true],
                ['field' => 'amount', 'label' => 'Jumlah (Rp)', 'tipe' => 'uang', 'wajib' => true],
                ['field' => 'payroll_date', 'label' => 'Tanggal Payroll', 'tipe' => 'tanggal', 'bantuan' => 'Wajib bila tidak berulang.'],
                ['field' => 'is_recurring', 'label' => 'Berulang tiap periode', 'tipe' => 'centang'],
                ['field' => 'from_date', 'label' => 'Berulang Sejak', 'tipe' => 'tanggal'],
                ['field' => 'to_date', 'label' => 'Berulang Sampai', 'tipe' => 'tanggal'],
                ['field' => 'overwrite_salary_structure_amount', 'label' => 'Timpa nilai komponen di struktur gaji', 'tipe' => 'centang', 'bawaan' => true],
                ['field' => 'deduct_full_tax_on_selected_payroll_date', 'label' => 'Potong pajak penuh pada tanggal payroll ini', 'tipe' => 'centang'],
            ],
            'bawaan' => [
                'company' => '@company',
                'currency' => '@currency',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'salary_component', 'label' => 'Komponen Gaji'],
                ['field' => 'type', 'label' => 'Jenis'],
                ['field' => 'amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                ['field' => 'payroll_date', 'label' => 'Tanggal Payroll', 'tipe' => 'tanggal'],
                ['field' => 'is_recurring', 'label' => 'Berulang', 'tipe' => 'centang'],
                ['field' => 'from_date', 'label' => 'Sejak', 'tipe' => 'tanggal'],
                ['field' => 'to_date', 'label' => 'Sampai', 'tipe' => 'tanggal'],
                ['field' => 'overwrite_salary_structure_amount', 'label' => 'Timpa Nilai Struktur', 'tipe' => 'centang'],
                ['field' => 'ref_docname', 'label' => 'Dokumen Rujukan'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
            ],
        ],

        'employee-incentive' => [
            'doctype' => 'Employee Incentive',
            'label' => 'Insentif Karyawan',
            'deskripsi' => 'Insentif sekali bayar; saat diajukan, ERP otomatis membuat Gaji Tambahan pada tanggal payroll.',
            'peran' => null,
            'milik_karyawan' => 'employee',
            'urut' => 'payroll_date desc',
            'tampil_docstatus' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'salary_component', 'label' => 'Komponen'],
                ['field' => 'incentive_amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                ['field' => 'payroll_date', 'label' => 'Tanggal Payroll', 'tipe' => 'tanggal'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Diajukan', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true,
                    'filter' => [['status', '=', 'Active']]],
                ['field' => 'salary_component', 'label' => 'Komponen Gaji', 'tipe' => 'link', 'doctype' => 'Salary Component', 'wajib' => true,
                    'filter' => [['type', '=', 'Earning']]],
                ['field' => 'incentive_amount', 'label' => 'Jumlah Insentif (Rp)', 'tipe' => 'uang', 'wajib' => true],
                ['field' => 'payroll_date', 'label' => 'Tanggal Payroll', 'tipe' => 'tanggal', 'wajib' => true],
            ],
            'bawaan' => [
                'company' => '@company',
                'currency' => '@currency',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'salary_component', 'label' => 'Komponen Gaji'],
                ['field' => 'incentive_amount', 'label' => 'Jumlah Insentif', 'tipe' => 'uang'],
                ['field' => 'payroll_date', 'label' => 'Tanggal Payroll', 'tipe' => 'tanggal'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
            ],
        ],

        'retention-bonus' => [
            'doctype' => 'Retention Bonus',
            'label' => 'Bonus Retensi',
            'deskripsi' => 'Bonus retensi karyawan; saat diajukan, ERP otomatis membuat Gaji Tambahan pada tanggal pembayaran.',
            'peran' => null,
            'milik_karyawan' => 'employee',
            'urut' => 'bonus_payment_date desc',
            'tampil_docstatus' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'salary_component', 'label' => 'Komponen'],
                ['field' => 'bonus_amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                ['field' => 'bonus_payment_date', 'label' => 'Tanggal Bayar', 'tipe' => 'tanggal'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Diajukan', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'employee', 'label' => 'Karyawan', 'tipe' => 'link', 'doctype' => 'Employee', 'label_field' => 'employee_name', 'wajib' => true,
                    'filter' => [['status', '=', 'Active']]],
                ['field' => 'salary_component', 'label' => 'Komponen Gaji', 'tipe' => 'link', 'doctype' => 'Salary Component', 'wajib' => true,
                    'filter' => [['type', '=', 'Earning']]],
                ['field' => 'bonus_amount', 'label' => 'Jumlah Bonus (Rp)', 'tipe' => 'uang', 'wajib' => true],
                ['field' => 'bonus_payment_date', 'label' => 'Tanggal Pembayaran', 'tipe' => 'tanggal', 'wajib' => true],
            ],
            'bawaan' => [
                'company' => '@company',
                'currency' => '@currency',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'date_of_joining', 'label' => 'Tanggal Bergabung'],
                ['field' => 'salary_component', 'label' => 'Komponen Gaji'],
                ['field' => 'bonus_amount', 'label' => 'Jumlah Bonus', 'tipe' => 'uang'],
                ['field' => 'bonus_payment_date', 'label' => 'Tanggal Pembayaran', 'tipe' => 'tanggal'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
            ],
        ],

        'employee-benefit-application' => [
            'doctype' => 'Employee Benefit Application',
            'label' => 'Pengajuan Tunjangan',
            'deskripsi' => 'Pengajuan tunjangan fleksibel (flexible benefit) untuk satu periode payroll, dibatasi maks. tunjangan pada struktur gaji.',
            'peran' => null,
            'milik_karyawan' => 'employee',
            'urut' => 'date desc',
            'tampil_docstatus' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'payroll_period', 'label' => 'Periode Payroll'],
                ['field' => 'date', 'label' => 'Tanggal', 'tipe' => 'tanggal'],
                ['field' => 'max_benefits', 'label' => 'Maks. Tunjangan', 'tipe' => 'uang'],
                ['field' => 'total_amount', 'label' => 'Diajukan', 'tipe' => 'uang'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Diajukan', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => null, // semua karyawan boleh mengajukan untuk dirinya
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'payroll_period', 'label' => 'Periode Payroll', 'tipe' => 'link', 'doctype' => 'Payroll Period', 'wajib' => true],
                ['field' => 'date', 'label' => 'Tanggal Pengajuan', 'tipe' => 'tanggal', 'wajib' => true],
            ],
            'anak_form' => [
                [
                    'field' => 'employee_benefits',
                    'label' => 'Rincian Tunjangan',
                    'wajib' => true,
                    'kolom' => [
                        ['field' => 'earning_component', 'label' => 'Komponen Tunjangan', 'tipe' => 'link', 'doctype' => 'Salary Component', 'wajib' => true,
                            'filter' => [['type', '=', 'Earning'], ['is_flexible_benefit', '=', 1]]],
                        ['field' => 'amount', 'label' => 'Jumlah (Rp)', 'tipe' => 'uang', 'wajib' => true, 'lebar' => 'w-44'],
                    ],
                ],
            ],
            'bawaan' => [
                'employee' => '@employee',
                'company' => '@company',
                'currency' => '@currency',
                'date' => '@today',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'payroll_period', 'label' => 'Periode Payroll'],
                ['field' => 'date', 'label' => 'Tanggal Pengajuan', 'tipe' => 'tanggal'],
                ['field' => 'max_benefits', 'label' => 'Maks. Tunjangan', 'tipe' => 'uang'],
                ['field' => 'remaining_benefit', 'label' => 'Sisa Tunjangan', 'tipe' => 'uang'],
                ['field' => 'total_amount', 'label' => 'Total Diajukan', 'tipe' => 'uang'],
                ['field' => 'pro_rata_dispensed_amount', 'label' => 'Dibayar Prorata', 'tipe' => 'uang'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
            ],
            'anak' => [
                ['field' => 'employee_benefits', 'label' => 'Rincian Tunjangan', 'kolom' => [
                    ['field' => 'earning_component', 'label' => 'Komponen'],
                    ['field' => 'amount', 'label' => 'Jumlah', 'tipe' => 'uang'],
                    ['field' => 'pay_against_benefit_claim', 'label' => 'Bayar via Klaim', 'tipe' => 'centang'],
                ]],
            ],
        ],

        'employee-benefit-claim' => [
            'doctype' => 'Employee Benefit Claim',
            'label' => 'Klaim Tunjangan',
            'deskripsi' => 'Klaim pembayaran tunjangan fleksibel yang dibayar berdasarkan klaim; masuk ke slip gaji berikutnya.',
            'peran' => null,
            'milik_karyawan' => 'employee',
            'urut' => 'claim_date desc',
            'tampil_docstatus' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nomor'],
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'earning_component', 'label' => 'Komponen'],
                ['field' => 'claim_date', 'label' => 'Tanggal Klaim', 'tipe' => 'tanggal'],
                ['field' => 'claimed_amount', 'label' => 'Jumlah Klaim', 'tipe' => 'uang'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Diajukan', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => null, // semua karyawan boleh mengklaim untuk dirinya
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'earning_component', 'label' => 'Komponen Tunjangan', 'tipe' => 'link', 'doctype' => 'Salary Component', 'wajib' => true,
                    'filter' => [['type', '=', 'Earning'], ['is_flexible_benefit', '=', 1]]],
                ['field' => 'claim_date', 'label' => 'Tanggal Klaim', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'claimed_amount', 'label' => 'Jumlah Klaim (Rp)', 'tipe' => 'uang', 'wajib' => true],
            ],
            'bawaan' => [
                'employee' => '@employee',
                'company' => '@company',
                'currency' => '@currency',
                'claim_date' => '@today',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'detail' => [
                ['field' => 'employee_name', 'label' => 'Karyawan'],
                ['field' => 'department', 'label' => 'Departemen'],
                ['field' => 'earning_component', 'label' => 'Komponen Tunjangan'],
                ['field' => 'claim_date', 'label' => 'Tanggal Klaim', 'tipe' => 'tanggal'],
                ['field' => 'max_amount_eligible', 'label' => 'Maks. Dapat Diklaim', 'tipe' => 'uang'],
                ['field' => 'claimed_amount', 'label' => 'Jumlah Klaim', 'tipe' => 'uang'],
                ['field' => 'salary_slip', 'label' => 'Dibayar pada Slip Gaji'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
            ],
        ],

        'payroll-period' => [
            'doctype' => 'Payroll Period',
            'label' => 'Periode Payroll',
            'deskripsi' => 'Periode tahunan payroll (mis. tahun fiskal) yang dipakai perhitungan pajak dan tunjangan fleksibel.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'start_date desc',
            'kolom' => [
                ['field' => 'name', 'label' => 'Nama Periode'],
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'start_date', 'label' => 'Mulai', 'tipe' => 'tanggal'],
                ['field' => 'end_date', 'label' => 'Selesai', 'tipe' => 'tanggal'],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'name', 'label' => 'Nama Periode', 'tipe' => 'teks', 'wajib' => true, 'hanya_baru' => true, 'bantuan' => 'Contoh: 2026'],
                ['field' => 'start_date', 'label' => 'Tanggal Mulai', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'end_date', 'label' => 'Tanggal Selesai', 'tipe' => 'tanggal', 'wajib' => true],
            ],
            'anak_form' => [
                [
                    'field' => 'periods',
                    'label' => 'Sub-periode (opsional)',
                    'kolom' => [
                        ['field' => 'start_date', 'label' => 'Mulai', 'tipe' => 'tanggal', 'wajib' => true, 'lebar' => 'w-44'],
                        ['field' => 'end_date', 'label' => 'Selesai', 'tipe' => 'tanggal', 'wajib' => true, 'lebar' => 'w-44'],
                    ],
                ],
            ],
            'bawaan' => ['company' => '@company'],
            'aksi_dokumen' => [
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'detail' => [
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'start_date', 'label' => 'Tanggal Mulai', 'tipe' => 'tanggal'],
                ['field' => 'end_date', 'label' => 'Tanggal Selesai', 'tipe' => 'tanggal'],
            ],
            'anak' => [
                ['field' => 'periods', 'label' => 'Sub-periode', 'kolom' => [
                    ['field' => 'start_date', 'label' => 'Mulai', 'tipe' => 'tanggal'],
                    ['field' => 'end_date', 'label' => 'Selesai', 'tipe' => 'tanggal'],
                ]],
            ],
        ],

        'income-tax-slab' => [
            'doctype' => 'Income Tax Slab',
            'label' => 'Lapisan Pajak Penghasilan',
            'deskripsi' => 'Tarif pajak progresif (mis. PPh 21) yang dipakai komponen potongan berbasis penghasilan kena pajak.',
            'peran' => ['hr_manager', 'hr_user'],
            'milik_karyawan' => null,
            'urut' => 'effective_from desc',
            'tampil_docstatus' => true,
            'kolom' => [
                ['field' => 'name', 'label' => 'Nama'],
                ['field' => 'effective_from', 'label' => 'Berlaku Sejak', 'tipe' => 'tanggal'],
                ['field' => 'currency', 'label' => 'Mata Uang'],
                ['field' => 'allow_tax_exemption', 'label' => 'Ada PTKP', 'tipe' => 'centang'],
                ['field' => 'disabled', 'label' => 'Nonaktif', 'tipe' => 'centang'],
                ['field' => 'docstatus', 'label' => 'Status', 'tipe' => 'status'],
            ],
            'status' => [
                'field' => 'docstatus',
                'peta' => [
                    0 => ['label' => 'Draf', 'warna' => 'slate'],
                    1 => ['label' => 'Diajukan', 'warna' => 'success'],
                    2 => ['label' => 'Dibatalkan', 'warna' => 'danger'],
                ],
            ],
            'form_peran' => ['hr_manager', 'hr_user'],
            'ubah_peran' => ['hr_manager', 'hr_user'],
            'form' => [
                ['field' => 'name', 'label' => 'Nama Lapisan', 'tipe' => 'teks', 'wajib' => true, 'hanya_baru' => true, 'bantuan' => 'Contoh: PPh 21 2026'],
                ['field' => 'effective_from', 'label' => 'Berlaku Sejak', 'tipe' => 'tanggal', 'wajib' => true],
                ['field' => 'allow_tax_exemption', 'label' => 'Izinkan pengurang pajak (PTKP)', 'tipe' => 'centang'],
                ['field' => 'standard_tax_exemption_amount', 'label' => 'Pengurang Standar (Rp/tahun)', 'tipe' => 'uang'],
                ['field' => 'disabled', 'label' => 'Nonaktif', 'tipe' => 'centang'],
            ],
            'anak_form' => [
                [
                    'field' => 'slabs',
                    'label' => 'Lapisan Tarif (per tahun)',
                    'wajib' => true,
                    'kolom' => [
                        ['field' => 'from_amount', 'label' => 'Dari (Rp)', 'tipe' => 'uang', 'wajib' => true, 'lebar' => 'w-44'],
                        ['field' => 'to_amount', 'label' => 'Sampai (Rp)', 'tipe' => 'uang', 'lebar' => 'w-44'],
                        ['field' => 'percent_deduction', 'label' => 'Tarif (%)', 'tipe' => 'angka', 'wajib' => true, 'lebar' => 'w-28'],
                        ['field' => 'condition', 'label' => 'Syarat', 'tipe' => 'kode', 'lebar' => 'w-48'],
                    ],
                ],
            ],
            'bawaan' => [
                'company' => '@company',
                'currency' => '@currency',
            ],
            'aksi_dokumen' => [
                'ajukan' => ['peran' => ['hr_manager']],
                'batalkan' => ['peran' => ['hr_manager']],
                'hapus' => ['peran' => ['hr_manager']],
            ],
            'detail' => [
                ['field' => 'company', 'label' => 'Perusahaan'],
                ['field' => 'effective_from', 'label' => 'Berlaku Sejak', 'tipe' => 'tanggal'],
                ['field' => 'currency', 'label' => 'Mata Uang'],
                ['field' => 'allow_tax_exemption', 'label' => 'Izinkan PTKP', 'tipe' => 'centang'],
                ['field' => 'standard_tax_exemption_amount', 'label' => 'Pengurang Standar', 'tipe' => 'uang'],
                ['field' => 'disabled', 'label' => 'Nonaktif', 'tipe' => 'centang'],
                ['field' => 'docstatus', 'label' => 'Status Dokumen', 'tipe' => 'docstatus'],
            ],
            'anak' => [
                ['field' => 'slabs', 'label' => 'Lapisan Tarif', 'kolom' => [
                    ['field' => 'from_amount', 'label' => 'Dari', 'tipe' => 'uang'],
                    ['field' => 'to_amount', 'label' => 'Sampai', 'tipe' => 'uang'],
                    ['field' => 'percent_deduction', 'label' => 'Tarif', 'tipe' => 'persen'],
                    ['field' => 'condition', 'label' => 'Syarat', 'tipe' => 'kode'],
                ]],
                ['field' => 'other_taxes_and_charges', 'label' => 'Pajak/Biaya Lain', 'kolom' => [
                    ['field' => 'description', 'label' => 'Keterangan'],
                    ['field' => 'percent', 'label' => 'Persen', 'tipe' => 'persen'],
                    ['field' => 'min_taxable_income', 'label' => 'Min. Penghasilan', 'tipe' => 'uang'],
                    ['field' => 'max_taxable_income', 'label' => 'Maks. Penghasilan', 'tipe' => 'uang'],
                ]],
            ],
        ],
    ],
];
