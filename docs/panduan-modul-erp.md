# Panduan Modul ERP — HPY Karyawan

Panduan penggunaan lima grup modul HR yang terhubung langsung ke ERP HPY
(`soilens.hpy.co.id`): **Performance, Recruitment, Employee Lifecycle,
Training, dan Pinjaman**. Semua data dibaca dan disimpan langsung ke ERP —
portal tidak menyimpan salinan data.

## Peran & hak akses

| Peran | Keterangan |
|---|---|
| **Karyawan** | Melihat data miliknya sendiri; bisa mengajukan pinjaman, pengaduan (grievance), dan feedback pelatihan. |
| **Staf HR** (`hr_user`) | Melihat data seluruh karyawan; membuat sebagian besar dokumen. |
| **Manajer HR** (`hr_manager`) | Semua hak Staf HR + menyetujui/menolak (pinjaman, job offer, grievance) dan dokumen sensitif (promosi, template KPI). |

## Pola umum semua modul

Semua modul memakai pola tampilan yang sama:

1. **Buka dari sidebar** — klik grup (mis. *Pinjaman*) sehingga submenu terbuka, lalu klik modulnya.
2. **Saring** — dropdown **Tampilkan** (*Milik saya / Seluruh karyawan*, khusus HR) dan **Status**.
3. **Buat dokumen** — tombol biru **“+ Buat …”** di kanan atas membuka formulir; kolom bertanda `*` wajib diisi; klik **Simpan**.
4. **Detail** — klik nomor dokumen atau tautan **Detail** untuk melihat halaman rinci beserta tabel anaknya (jadwal angsuran, checklist, daftar KRA, dsb.).
5. **Aksi status** — pada modul tertentu, tautan aksi (mis. **Setujui / Tolak**) tampil di kolom paling kanan sesuai wewenang peran Anda.

---

# 5. Performance

## 5.1 Appraisal Template (template KPI)

**Akses:** lihat = HR; buat = Manajer HR.
Template berisi daftar **KRA** (Key Result Area) dan bobotnya — dipakai sebagai dasar penilaian Appraisal. **Total bobot seluruh KRA harus 100.**

![Daftar Appraisal Template](images/panduan/daftar-appraisal-template.png)

**Cara membuat:** *Performance → Appraisal Template → + Buat Appraisal Template*

1. Isi **Nama Template** (mis. “KPI Staff Produksi 2026”).
2. Pada **Daftar KRA**, isi tiap baris: nama KRA + **Bobot (%)**. Tambah baris dengan **+ Tambah Baris**.
3. Pastikan total bobot = 100, lalu **Simpan**.

![Formulir Appraisal Template](images/panduan/form-appraisal-template.png)

## 5.2 Appraisal (penilaian kinerja)

**Akses:** karyawan melihat penilaian miliknya; HR melihat semua & membuat.
Saat dibuat, daftar KRA **otomatis disalin dari template** yang dipilih. Skor tiap KRA (0–5) diisi penilai di ERP; skor total tampil di daftar dan detail.

![Daftar Appraisal](images/panduan/daftar-appraisal.png)

**Cara membuat:** *Performance → Appraisal → + Buat Appraisal*

1. Pilih **Karyawan** dan **Template KPI**.
2. Isi **Tanggal Mulai / Selesai** periode penilaian.
3. (Opsional) Catatan → **Simpan**. Status awal: **Draf**.

![Formulir Appraisal](images/panduan/form-appraisal.png)

> **Catatan versi ERP:** doctype *Goal* dan *Employee Feedback 360* baru ada di HRMS v14+; pada ERP HPY (v13) fungsi KRA/goal tercakup di dalam Appraisal ini.

---

# 6. Recruitment (khusus HR)

## 6.1 Job Opening (lowongan)

Status **Dibuka/Ditutup** bisa diubah lewat aksi di kolom kanan daftar.

![Daftar Job Opening](images/panduan/daftar-job-opening.png)

**Cara membuat:** isi **Judul Lowongan**, **Jabatan** (wajib), Departemen, Status, dan Deskripsi Pekerjaan.

![Formulir Job Opening](images/panduan/form-job-opening.png)

## 6.2 Job Applicant (pelamar)

Melacak pelamar dan status seleksinya: **Baru → Dihubungi / Ditunda → Diterima / Ditolak** (aksi ubah status di kolom kanan).

![Daftar Job Applicant](images/panduan/daftar-job-applicant.png)

**Cara membuat:** isi **Nama Pelamar** & **Email** (wajib), telepon, pilih **Lowongan**, jabatan, surat lamaran, dan tautan CV.

![Formulir Job Applicant](images/panduan/form-job-applicant.png)

Halaman detail menampilkan profil lengkap pelamar:

![Detail Job Applicant](images/panduan/detail-job-applicant.png)

## 6.3 Job Offer (surat penawaran kerja)

**Buat = Manajer HR.** Nama & email pelamar terisi **otomatis** dari data Job Applicant yang dipilih. Setelah pelamar menjawab, gunakan aksi **Tandai Diterima / Tandai Ditolak**.

![Daftar Job Offer](images/panduan/daftar-job-offer.png)

**Cara membuat:** pilih **Pelamar**, isi **Tanggal Penawaran**, **Jabatan**, dan Syarat & Ketentuan.

![Formulir Job Offer](images/panduan/form-job-offer.png)

## 6.4 Staffing Plan (perencanaan headcount)

**Buat = Manajer HR.** Rencana kebutuhan tenaga kerja per jabatan untuk satu periode.

![Daftar Staffing Plan](images/panduan/daftar-staffing-plan.png)

**Cara membuat:** isi **Nama Rencana**, periode **Dari/Sampai Tanggal**, lalu tambahkan baris **Rincian Kebutuhan per Jabatan** (jabatan, jumlah lowongan, target posisi, perkiraan biaya per posisi).

![Formulir Staffing Plan](images/panduan/form-staffing-plan.png)

---

# 7. Employee Lifecycle

## 7.1 Employee Onboarding (khusus HR)

Checklist proses masuk karyawan baru. Pilih **Template Onboarding** agar daftar aktivitas **otomatis tersalin** dari template; progres tiap aktivitas dicentang di ERP.

![Daftar Onboarding](images/panduan/daftar-onboarding.png)

**Cara membuat:** pilih **Pelamar** dan **Job Offer** (wajib — onboarding selalu berangkat dari offer yang diterima), isi **Nama Karyawan**, tanggal bergabung, template, departemen, jabatan.

![Formulir Onboarding](images/panduan/form-onboarding.png)

## 7.2 Employee Separation (resign / exit clearance, khusus HR)

Checklist proses keluar karyawan. Sama seperti onboarding: pilih **Template Exit Clearance** untuk menyalin aktivitas otomatis; catatan **Exit Interview** bisa diisi di formulir.

![Daftar Separation](images/panduan/daftar-separation.png)
![Formulir Separation](images/panduan/form-separation.png)

Halaman detail menampilkan checklist clearance:

![Detail Separation](images/panduan/detail-separation.png)

## 7.3 Employee Transfer (mutasi, khusus HR)

Catat mutasi karyawan dengan **Rincian Perubahan**: apa yang berubah (*Properti*, mis. “Departemen”), field ERP-nya (*Fieldname*, mis. `department`), nilai **Sebelum** dan **Sesudah**. Perubahan diterapkan ke data induk karyawan saat dokumen di-*submit* di ERP.

![Daftar Transfer](images/panduan/daftar-transfer.png)
![Formulir Transfer](images/panduan/form-transfer.png)

## 7.4 Employee Promotion (promosi — buat khusus Manajer HR)

Sama seperti Transfer, dengan tanggal promosi dan rincian perubahan jabatan/golongan.

![Daftar Promotion](images/panduan/daftar-promotion.png)
![Formulir Promotion](images/panduan/form-promotion.png)

## 7.5 Employee Grievance (pengaduan — semua karyawan)

Setiap karyawan bisa membuat pengaduan; identitas pelapor otomatis dari akun yang login. **Manajer HR** menindaklanjuti lewat aksi: **Tandai Diselidiki / Tandai Selesai / Tandai Tidak Valid**.

![Daftar Grievance](images/panduan/daftar-grievance.png)

**Cara membuat:** isi **Perihal**, **Tanggal Kejadian**, **Jenis Pengaduan**, **Pihak Teradu**, dan **Uraian Kejadian**.

![Formulir Grievance](images/panduan/form-grievance.png)

## 7.6 Employee Skill Map (pemetaan keahlian)

Karyawan melihat peta keahliannya sendiri; HR melihat semua dan membuat. Satu karyawan hanya punya **satu** skill map (dokumen dinamai sesuai ID karyawan).

![Daftar Skill Map](images/panduan/daftar-skill-map.png)

**Cara membuat (HR):** pilih **Karyawan**, lalu isi baris keahlian: **Skill**, **Tingkat (1–5)**, tanggal evaluasi.

![Formulir Skill Map](images/panduan/form-skill-map.png)

---

# 8. Training

## 8.1 Training Program

Katalog program pelatihan. Semua karyawan bisa melihat; HR membuat.

![Daftar Training Program](images/panduan/daftar-training-program.png)
![Formulir Training Program](images/panduan/form-training-program.png)

## 8.2 Training Event (jadwal pelatihan)

Kegiatan pelatihan berjadwal. Semua karyawan bisa melihat jadwal; HR membuat dan menandai **Selesai/Batal** lewat aksi status. Peserta ditambahkan di ERP; daftar peserta tampil di halaman detail.

![Daftar Training Event](images/panduan/daftar-training-event.png)

**Cara membuat (HR):** isi **Nama Kegiatan**, **Jenis** (Seminar/Workshop/…), **Lokasi**, **Waktu Mulai/Selesai**, dan **Pengantar/Materi** (semua wajib).

![Formulir Training Event](images/panduan/form-training-event.png)

## 8.3 Training Result (hasil pelatihan, khusus HR)

Nilai peserta per kegiatan: jam, nilai (grade), komentar — satu baris per peserta.

![Daftar Training Result](images/panduan/daftar-training-result.png)
![Formulir Training Result](images/panduan/form-training-result.png)

## 8.4 Training Feedback (umpan balik — semua karyawan)

Karyawan yang mengikuti pelatihan bisa mengirim umpan balik: pilih **Kegiatan Pelatihan** dan tulis **Umpan Balik**.

![Daftar Training Feedback](images/panduan/daftar-training-feedback.png)
![Formulir Training Feedback](images/panduan/form-training-feedback.png)

---

# 9. Pinjaman (Loans)

Alur lengkap: **karyawan mengajukan → Manajer HR menyetujui → ERP mencairkan
(dokumen Loan) → angsuran dipotong otomatis dari slip gaji (tercatat sebagai
Loan Repayment)**.

## 9.1 Pengajuan Pinjaman (semua karyawan)

![Daftar Pengajuan Pinjaman](images/panduan/daftar-loan-application.png)

**Cara mengajukan:**

1. *Pinjaman → Pengajuan Pinjaman → + Buat Pengajuan Pinjaman*.
2. Pilih **Jenis Pinjaman** dan isi **Jumlah Pinjaman**.
3. Pilih **Metode Angsuran**: *dicicil sekian periode* (isi **Jumlah Periode**) atau *nominal tetap per periode* (isi **Angsuran per Periode**).
4. Tulis keperluan → **Simpan**. Status awal: **Menunggu**.

![Formulir Pengajuan Pinjaman](images/panduan/form-loan-application.png)

**Persetujuan (Manajer HR):** buka daftar dengan *Tampilkan: Seluruh karyawan*, lalu klik **Setujui** atau **Tolak** pada pengajuan berstatus *Menunggu*.

Halaman detail menampilkan ringkasan bunga, periode, dan total kewajiban:

![Detail Pengajuan Pinjaman](images/panduan/detail-loan-application.png)

## 9.2 Pinjaman (baca-saja)

Pinjaman aktif hasil pencairan di ERP. Karyawan melihat pinjamannya sendiri; halaman detail menampilkan **jadwal angsuran** lengkap (pokok, bunga, sisa pinjaman) dan penanda **Potong dari Gaji**.

![Daftar Pinjaman](images/panduan/daftar-loan.png)

## 9.3 Pembayaran Pinjaman (baca-saja)

Riwayat angsuran, termasuk potongan otomatis dari slip gaji (kolom **Dari Gaji** ✓). Pembayaran tercatat otomatis dari proses payroll ERP.

![Daftar Pembayaran Pinjaman](images/panduan/daftar-loan-repayment.png)

---

## Catatan teknis

- **Pencairan pinjaman, submit dokumen, dan pengisian skor appraisal** tetap dilakukan di ERP HPY — portal menangani pengajuan, persetujuan status, dan pemantauan.
- Data pilihan (jenis pinjaman, jabatan, departemen, dst.) diambil langsung dari ERP dan di-cache 10 menit; data baru di ERP muncul di formulir paling lambat 10 menit kemudian.
- Untuk memperbarui screenshot panduan ini: `php artisan test --filter=PanduanHtmlTest` dengan env `PANDUAN_DIR`, lalu screenshot berkas HTML yang dihasilkan (lihat `tests/Feature/PanduanHtmlTest.php`).
