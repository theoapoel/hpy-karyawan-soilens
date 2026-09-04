# HPY Karyawan — Portal HR ERP HPY

Aplikasi web untuk karyawan dan tim HR yang terhubung langsung ke **ERP HPY** melalui REST API.
Seluruh data induk (karyawan, kehadiran, cuti, penggajian) tetap tersimpan di ERP HPY; portal ini
hanya menyimpan sesi, cache, log, dan pemetaan pengguna.

Dikembangkan oleh **HPY Solution** — [hpysolution.com](https://hpysolution.com)

---

## Fitur

| Modul | Kemampuan |
|---|---|
| **Dashboard** | Karyawan aktif, hadir hari ini, cuti hari ini, terlambat hari ini, grafik kehadiran 7 hari, absensi cepat |
| **Karyawan** | Daftar karyawan dengan pencarian, penyaring status/departemen/jabatan, halaman detail lengkap |
| **Absensi Saya** | Absen masuk dan pulang dengan titik lokasi GPS, riwayat hari ini dan minggu berjalan |
| **Kehadiran** | Kalender bulanan berwarna, rekap per status, rincian per tanggal, penyaring karyawan (khusus HR) |
| **Laporan Kehadiran** | Matriks karyawan × tanggal (pengganti *Monthly Attendance Sheet*): tingkat kehadiran dan pembanding bulan lalu, grafik harian, penanda terlambat/pulang awal, tampilan ringkasan yang bisa diurutkan, rincian per karyawan, ekspor Excel 3 lembar, dan cetak/PDF. Pengaturan di `config/laporan_kehadiran.php` |
| **Ulang Tahun** | Pengganti *Employee Birthday*: daftar per tanggal dengan usia dan hitung mundur, ikhtisar 12 bulan, penyaring departemen, daftar karyawan tanpa tanggal lahir, ekspor Excel dan cetak. Usia dan unduhan hanya untuk HR |
| **Kerja di Hari Libur** | Pengganti *Employees Working on a Holiday*: rentang tanggal bebas dengan preset, hari libur dicek per karyawan (Holiday List karyawan → bawaan perusahaan → akhir pekan konfigurasi), tampilan rincian / per karyawan / per tanggal, ekspor Excel dan cetak |
| **Cuti** | Saldo cuti, formulir pengajuan, pembatalan, serta persetujuan/penolakan oleh Manajer HR |
| **Slip Gaji** | Riwayat slip gaji, rincian pendapatan dan potongan, unduh berkas PDF |
| **Hari Libur** | Daftar hari libur perusahaan per tahun |
| **Profil Saya** | Data kepegawaian, data pribadi, dan kontak milik sendiri |

### Peran pengguna

Peran pada ERP HPY dipetakan otomatis saat pengguna masuk:

| Peran di ERP HPY | Peran portal | Hak akses |
|---|---|---|
| HR Manager | `hr_manager` | Seluruh modul, termasuk menyetujui dan menolak cuti |
| HR User | `hr_user` | Melihat seluruh data karyawan dan kehadiran, tanpa hak persetujuan |
| Employee | `employee` | Hanya data dan pengajuan miliknya sendiri |

Peran tertinggi yang dimiliki pengguna yang berlaku. Pemetaan dapat diubah di `config/erp.php`.

---

## Kebutuhan Sistem

- PHP **8.2** atau lebih baru (ekstensi: `curl`, `mbstring`, `openssl`, `pdo_mysql`, `gd`)
- Composer 2
- Node.js 18 atau lebih baru + npm
- MariaDB 10.4 / MySQL 8 (hanya untuk sesi, cache, antrean, dan pemetaan pengguna)
- Akses jaringan ke server ERP HPY

---

## Cara Instalasi

```bash
# 1. Ambil kode sumber dan pasang dependensi
composer install
npm install

# 2. Siapkan berkas konfigurasi
cp .env.example .env
php artisan key:generate

# 3. Buat basis data (contoh)
mysql -u root -e "CREATE DATABASE hpy_karyawan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Sesuaikan .env — lihat bagian Konfigurasi di bawah

# 5. Jalankan migrasi dan isi peran bawaan
php artisan migrate --seed

# 6. Bangun aset antarmuka
npm run build

# 7. Uji koneksi ke ERP HPY
php artisan erp:test --usr=nama@perusahaan.com --pwd=katasandi
```

Selama pengembangan, jalankan `npm run dev` agar perubahan CSS/JS langsung terpakai tanpa
perlu `npm run build` berulang kali.

### Menjalankan aplikasi

**XAMPP / Apache (folder di dalam `htdocs`)**

Arahkan peramban ke `http://localhost/hpy_employee/public`.
Berkas `.htaccess` pada akar proyek mengalihkan `http://localhost/hpy_employee/` ke folder `public`
dan memblokir akses langsung ke `.env`, `composer.json`, dan berkas log.

> Bila nama foldernya bukan `hpy_employee`, sesuaikan baris `RewriteBase /hpy_employee/`
> pada `.htaccess` dan nilai `APP_URL` pada `.env`.

**Server bawaan PHP**

```bash
php artisan serve       # http://localhost:8000
```

---

## Konfigurasi

Bagian penting pada `.env`:

```env
APP_NAME="HPY Karyawan"
APP_URL=http://localhost/hpy_employee/public   # wajib sesuai alamat sebenarnya

DB_CONNECTION=mysql
DB_DATABASE=hpy_karyawan
DB_USERNAME=root
DB_PASSWORD=

# Koneksi ERP HPY
ERP_API_URL=https://erp.perusahaan.co.id
ERP_API_KEY=
ERP_API_SECRET=
ERP_VERIFY_SSL=true
ERP_TIMEOUT=30
ERP_SESSION_TTL=300     # lama cache pemeriksaan sesi (detik)
```

`APP_URL` menentukan alamat aset dan alamat komunikasi antarmuka. Bila salah, halaman akan
tampil tanpa gaya atau tombol tidak merespons.

### Membuat API Key dan Secret di ERP HPY

Kunci API dipakai untuk permintaan atas nama sistem (bukan atas nama pengguna). Portal tetap
dapat berjalan tanpa kunci ini, karena setiap pengguna memakai sesi miliknya sendiri.

1. Masuk ke ERP HPY sebagai administrator.
2. Buka daftar **User**, lalu pilih pengguna yang akan dipakai sebagai akun sistem.
3. Gulir ke bagian **API Access** (Setelan API).
4. Tekan **Generate Keys**.
5. **API Secret hanya ditampilkan satu kali** — segera salin dan simpan.
   *API Key* tetap dapat dilihat kembali pada halaman pengguna tersebut.
6. Isikan keduanya ke `.env`:

   ```env
   ERP_API_KEY=xxxxxxxxxxxxxxx
   ERP_API_SECRET=yyyyyyyyyyyyyyy
   ```

7. Pastikan akun tersebut memiliki peran yang memadai (mis. *HR Manager*) agar dapat membaca
   data yang dibutuhkan.
8. Uji dengan `php artisan erp:test`.

### Perintah bantuan

```bash
php artisan erp:test --usr=… --pwd=…        # uji koneksi dan kredensial
php artisan erp:uji-modul --usr=… --pwd=…   # uji seluruh modul HR terhadap data sebenarnya
```

---

## Struktur Kode

```
app/
├── Auth/ErpUserProvider.php            Validasi kredensial ke ERP HPY
├── Console/Commands/                   Perintah uji koneksi dan modul
├── Exceptions/ErpException.php         Galat komunikasi dengan pesan berbahasa Indonesia
├── Http/
│   ├── Controllers/Auth/               Masuk dan keluar
│   ├── Controllers/HR/                 Halaman tiap modul
│   └── Middleware/EnsureErpSession.php Memastikan sesi ERP masih berlaku
├── Livewire/HR/                        Komponen antarmuka dinamis
├── Models/User.php                     Pemetaan pengguna lokal
├── Services/Erp/
│   ├── ErpClient.php                   Pembungkus REST API
│   ├── ErpAuthService.php              Alur masuk, keluar, dan sinkronisasi pengguna
│   ├── EmployeeService.php
│   ├── CheckinService.php
│   ├── AttendanceService.php
│   ├── LeaveService.php
│   ├── SalarySlipService.php
│   └── HolidayService.php
└── Support/LivewireSubDirektori.php    Dukungan pemasangan pada sub-direktori

config/erp.php                          Alamat server, kunci API, pemetaan peran
resources/views/                        Tata letak, komponen, dan halaman
docs/postman/                           Koleksi Postman untuk menguji API
```

### Alur masuk

1. Email dan kata sandi diteruskan ke ERP HPY.
2. Sesi hasil login disimpan pada session Laravel (tidak pernah menyimpan kata sandi).
3. Data pengguna, peran, dan karyawan terkait disalin ke tabel `users`.
4. Setiap permintaan berikutnya memeriksa keabsahan sesi, dengan cache 5 menit.

---

## Tampilan: Tema & Motion

Gaya tampilan mengikuti **HPYERP** (palet Google: Blue 600, Green 700, Orange 700, Red 600, netral abu) dengan
dukungan tema terang/gelap dan animasi berbasis [Motion](https://motion.dev).

### Token warna

Warna didefinisikan sekali sebagai variabel CSS di `resources/css/app.css` (triplet RGB pada `:root` dan `html.dark`),
lalu dipetakan ke utilitas Tailwind di `tailwind.config.js`. Gunakan token, bukan warna mentah:

| Kebutuhan | Kelas |
|---|---|
| Latar halaman / kartu / input | `bg-ink`, `bg-surface`, `bg-surface-2` |
| Garis tepi | `border-edge`, `border-edge-2`, `divide-edge`, `ring-edge` |
| Teks judul / isi / redup | `text-bright`, `text-body`, `text-dim` |
| Aksen | `primary`, `success`, `warning` (ikon/isian), `warning-ink` (teks kecil), `danger` |
| Hover halus | `bg-hover` |

Komponen siap pakai: `.card` (+ `.card-glow`), `.pill-*` lewat `<x-badge>`, `.notice-*` untuk pemberitahuan,
`.btn-primary` / `.btn-ghost` / `.btn-danger` (+ `.btn-sm`), `.form-input` / `.form-select` / `.form-check` / `.form-file`,
`.num` untuk angka tabular, dan `.side-link` untuk navigasi.

### Tema gelap

Preferensi disimpan di `localStorage` dengan kunci `hpy-karyawan-theme`; bila belum ada, mengikuti `prefers-color-scheme`.
Kelas `dark` dipasang pada `<html>` oleh skrip inline di `partials/head.blade.php` sebelum CSS dimuat agar tidak berkedip.
Toggle tersedia lewat `$store.theme.toggle()` (Alpine). Grafik Chart.js membaca warna dari `window.hpyChartColors()`
dan menyegarkan diri saat event `theme-changed` dipancarkan.

### Motion

`resources/js/motion.js` membungkus paket `motion` menjadi preset yang bisa dipakai langsung dari Blade:

```html
{{-- Mengikuti x-show: animasi masuk & keluar --}}
<div x-show="open" x-motion="dropdown">…</div>

{{-- Tanpa x-show: animasi saat elemen muncul (mis. dirender Livewire) --}}
<div x-motion="modal" role="dialog">…</div>

{{-- Saat halaman dimuat --}}
<main class="m-page">…</main>
<div class="m-stagger grid …">…kartu-kartu…</div>
```

Preset yang tersedia: `fade`, `scrim`, `dropdown`, `modal`, `reveal`, `toast`. Semua hanya memakai transform/opacity,
animasi keluar lebih cepat dari masuk, dan otomatis dilewati bila pengguna mengaktifkan *prefers-reduced-motion*.
Dari JS biasa: `window.hpyMotion.enter(el, 'toast')` / `window.hpyMotion.leave(el, 'toast')`.

---

## Cara Deploy ke VPS

Contoh untuk Ubuntu 22.04, Nginx, PHP-FPM 8.2.

### 1. Paket yang dibutuhkan

```bash
sudo apt update
sudo apt install -y nginx mariadb-server php8.2-fpm php8.2-mysql php8.2-curl \
                    php8.2-mbstring php8.2-xml php8.2-gd php8.2-zip unzip git
```

### 2. Menempatkan aplikasi

```bash
sudo mkdir -p /var/www/hpy-karyawan
sudo chown -R $USER:www-data /var/www/hpy-karyawan
cd /var/www/hpy-karyawan

git clone <alamat-repositori> .
composer install --no-dev --optimize-autoloader
npm ci && npm run build

cp .env.example .env
php artisan key:generate
# sesuaikan .env: APP_ENV=production, APP_DEBUG=false, APP_URL, DB_*, ERP_*
php artisan migrate --seed --force

sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 3. Nginx

`/etc/nginx/sites-available/hpy-karyawan`:

```nginx
server {
    listen 80;
    server_name karyawan.perusahaan.co.id;
    root /var/www/hpy-karyawan/public;

    index index.php;
    charset utf-8;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    client_max_body_size 20M;
}
```

```bash
sudo ln -s /etc/nginx/sites-available/hpy-karyawan /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx

# HTTPS
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d karyawan.perusahaan.co.id
```

Karena akar situs langsung menunjuk ke folder `public`, berkas `.htaccess` di akar proyek
tidak dipakai sama sekali pada penerapan ini.

### 4. Supervisor (pekerja antrean)

`/etc/supervisor/conf.d/hpy-karyawan-worker.conf`:

```ini
[program:hpy-karyawan-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/hpy-karyawan/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/hpy-karyawan/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo apt install -y supervisor
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start hpy-karyawan-worker:*
```

### 5. Penjadwal

```bash
sudo crontab -u www-data -e
```

```cron
* * * * * cd /var/www/hpy-karyawan && php artisan schedule:run >> /dev/null 2>&1
```

### 6. Setiap kali memperbarui

```bash
cd /var/www/hpy-karyawan
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo supervisorctl restart hpy-karyawan-worker:*
```

---

## Pengujian API

Koleksi Postman tersedia di `docs/postman/`:

- `HPY-Karyawan-ERP.postman_collection.json`
- `HPY-Karyawan-ERP.postman_environment.json`

Impor keduanya, isi variabel `erp_url`, `erp_user`, `erp_password` (atau `api_key` dan
`api_secret`), lalu jalankan permintaan **Login** terlebih dahulu agar sesi tersimpan.

---

## Pemecahan Masalah

| Gejala | Penyebab dan penanganan |
|---|---|
| Halaman tampil tanpa gaya | `npm run build` belum dijalankan setelah ada perubahan tampilan |
| Tombol tidak merespons, data tidak muncul | `APP_URL` tidak sesuai alamat sebenarnya; perbaiki lalu `php artisan config:clear` |
| "Tidak dapat terhubung ke server ERP HPY" | Periksa `ERP_API_URL`, jaringan, dan sertifikat. Untuk server uji tanpa sertifikat resmi, setel `ERP_VERIFY_SSL=false` |
| "Email atau kata sandi salah" padahal benar | Akun terkunci atau nonaktif di ERP HPY |
| "Sesi Anda telah berakhir" berulang | Waktu server berbeda jauh, atau sesi ERP dibatasi; periksa juga `ERP_SESSION_TTL` |
| Saldo cuti tampil "tidak tersedia" | Belum ada Leave Allocation untuk karyawan tersebut di ERP HPY |
| Slip gaji kosong | Proses penggajian pada periode tersebut belum dijalankan di ERP HPY |
| Menu Karyawan tidak terlihat | Peran Anda `employee`; menu tersebut khusus HR |

---

## Catatan Keamanan

- Kata sandi pengguna **tidak pernah disimpan** oleh portal; autentikasi sepenuhnya di ERP HPY.
- Halaman masuk dibatasi 10 percobaan per menit per alamat IP.
- Sesi diperiksa keabsahannya secara berkala; sesi yang berakhir langsung mengeluarkan pengguna.
- Jangan pernah menyertakan `.env` ke dalam repositori.
- Pada penerapan produksi, setel `APP_DEBUG=false` dan gunakan HTTPS.

---

&copy; HPY Solution — [hpysolution.com](https://hpysolution.com)
