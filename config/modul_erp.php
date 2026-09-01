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
    ],
];
