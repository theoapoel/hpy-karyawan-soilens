<?php

namespace App\Services\Erp;

use App\Exceptions\ErpException;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

/**
 * Autentikasi portal terhadap ERP HPY.
 *
 * Alur masuk:
 *  1. Kredensial diteruskan ke server ERP HPY.
 *  2. Sesi hasil login disimpan pada session Laravel.
 *  3. Data pengguna dan karyawan terkait disalin ke tabel lokal `users`.
 *  4. Pengguna dimasukkan ke guard Laravel.
 */
class ErpAuthService
{
    public function __construct(protected ErpClient $erp) {}

    /* ---------------------------------------------------------------------
     | Masuk & keluar
     |-------------------------------------------------------------------- */

    /**
     * Proses masuk. Melempar ErpException bila kredensial salah atau server
     * tidak dapat dihubungi.
     */
    public function login(string $pengenal, string $password, bool $ingatSaya = false): User
    {
        // $pengenal boleh berupa email atau username ERP; ERP mengembalikan email kanonik lewat cookie user_id.
        $sesi = $this->erp->login($pengenal, $password);

        $this->simpanSesi($sesi['sid']);

        $email = $sesi['user_id'] ?: $pengenal;

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = $this->cariEmailPengguna($pengenal) ?: $email;
        }

        $pengguna = $this->sinkronPengguna($email, $sesi['full_name'] ?? null);

        Auth::login($pengguna, $ingatSaya);
        Session::regenerate();
        $this->simpanSesi($sesi['sid']); // pasang ulang setelah session diregenerasi

        $pengguna->forceFill([
            'last_login_at' => now(),
            'erp_sid_cached_at' => now(),
        ])->save();

        return $pengguna;
    }

    /** Proses keluar: akhiri sesi di ERP HPY lalu bersihkan session Laravel. */
    public function logout(): void
    {
        $sid = $this->sid();

        if ($sid) {
            try {
                $this->erp->withSession($sid)->logout();
            } catch (ErpException $e) {
                Log::info('Sesi ERP HPY sudah tidak berlaku saat keluar.');
            }

            Cache::forget($this->kunciCache($sid));
        }

        Auth::logout();
        Session::flush();
        Session::invalidate();
        Session::regenerateToken();
    }

    /* ---------------------------------------------------------------------
     | Sesi
     |-------------------------------------------------------------------- */

    public function sid(): ?string
    {
        return Session::get(config('erp.session_key'));
    }

    public function simpanSesi(string $sid): void
    {
        Session::put(config('erp.session_key'), $sid);
    }

    /**
     * Periksa apakah sesi ERP masih berlaku. Hasil disimpan sementara
     * (bawaan 5 menit) agar tidak memanggil server pada setiap permintaan.
     */
    public function sesiMasihBerlaku(): bool
    {
        $sid = $this->sid();

        if (! $sid) {
            return false;
        }

        // SEMENTARA (panduan): sesi tiruan untuk pengambilan screenshot lokal.
        if ($sid === 'dev-api' && app()->environment('local', 'testing')) {
            return true;
        }

        return Cache::remember(
            $this->kunciCache($sid),
            config('erp.session_validation_ttl'),
            fn () => $this->erp->withSession($sid)->penggunaAktif() !== null,
        );
    }

    /** Klien yang sudah membawa sesi pengguna yang sedang masuk. */
    public function klien(): ErpClient
    {
        // SEMENTARA (panduan): sesi tiruan memakai kunci API saat lokal.
        if ($this->sid() === 'dev-api' && app()->environment('local', 'testing')) {
            return $this->erp->withApiKey();
        }

        if (! $this->sid() && app()->runningInConsole()) {
            return $this->klienSistem();
        }

        return $this->erp->withSession($this->sid());
    }

    /**
     * Klien untuk proses tanpa sesi browser (perintah terminal, jadwal).
     * Masuk memakai ERP_USER/ERP_PASSWORD bila diisi; bila tidak, memakai kunci API.
     */
    public function klienSistem(): ErpClient
    {
        $user = config('erp.user');
        $password = config('erp.password');

        if ($user && $password) {
            $kunci = 'erp:sesi-sistem:'.sha1($user);
            $sid = Cache::get($kunci);

            if ($sid) {
                return $this->erp->withSession($sid);
            }

            $sesi = $this->erp->login($user, $password);
            Cache::put($kunci, $sesi['sid'], now()->addHours(6));

            return $this->erp;
        }

        if ($this->erp->hasApiKey()) {
            return $this->erp->withApiKey();
        }

        throw new ErpException('Tidak ada kredensial ERP untuk proses sistem: isi ERP_USER/ERP_PASSWORD atau ERP_API_KEY/ERP_API_SECRET.');
    }

    protected function kunciCache(string $sid): string
    {
        return 'erp:sesi:'.sha1($sid);
    }

    /* ---------------------------------------------------------------------
     | Sinkronisasi data pengguna
     |-------------------------------------------------------------------- */

    /**
     * Salin data pengguna dan karyawan dari ERP HPY ke tabel lokal `users`.
     */
    public function sinkronPengguna(string $email, ?string $namaLengkap = null): User
    {
        $klien = $this->erp->withSession($this->sid());

        $dataPengguna = [];
        $peranErp = [];

        try {
            $dataPengguna = $klien->getDocument('User', $email);
            $peranErp = collect($dataPengguna['roles'] ?? [])->pluck('role')->filter()->values()->all();
        } catch (ErpException $e) {
            // Sebagian akun tidak berhak membaca dokumen User miliknya sendiri.
            Log::info('Detail pengguna ERP HPY tidak dapat dibaca: '.$e->getMessage());
        }

        $karyawan = $this->cariKaryawan($klien, $email);

        $nama = $namaLengkap
            ?: ($dataPengguna['full_name'] ?? null)
            ?: ($karyawan['employee_name'] ?? null)
            ?: $email;

        return tap(User::firstOrNew(['email' => $email]), function (User $pengguna) use ($nama, $peranErp, $karyawan) {
            $pengguna->fill([
                'name' => $nama,
                'full_name' => $nama,
                'employee_id' => $karyawan['name'] ?? null,
                'employee_name' => $karyawan['employee_name'] ?? null,
                'company' => $karyawan['company'] ?? null,
                'department' => $karyawan['department'] ?? null,
                'designation' => $karyawan['designation'] ?? null,
                'avatar_url' => $karyawan['image'] ?? null,
                'role' => $this->petakanPeran($peranErp),
                'erp_roles' => $peranErp,
            ])->save();
        });
    }

    /** Cari email akun ERP dari username (cadangan bila cookie user_id tidak ada). */
    protected function cariEmailPengguna(string $username): ?string
    {
        try {
            $hasil = $this->erp->withSession($this->sid())->getResource('User', ['username' => $username], ['name'], 1);

            return $hasil[0]['name'] ?? null;
        } catch (ErpException $e) {
            Log::info('Email pengguna ERP HPY tidak dapat dicari dari username: '.$e->getMessage());

            return null;
        }
    }

    /** Cari data karyawan yang tertaut ke akun pengguna. */
    protected function cariKaryawan(ErpClient $klien, string $email): array
    {
        try {
            $hasil = $klien->getResource(
                'Employee',
                ['user_id' => $email],
                ['name', 'employee_name', 'company', 'department', 'designation', 'image', 'status'],
                1,
            );

            return $hasil[0] ?? [];
        } catch (ErpException $e) {
            Log::info('Data karyawan tidak dapat dibaca untuk '.$email.': '.$e->getMessage());

            return [];
        }
    }

    /**
     * Terjemahkan peran ERP HPY menjadi peran portal.
     * Peran dengan hak tertinggi yang menang.
     */
    public function petakanPeran(array $peranErp): string
    {
        foreach (config('erp.role_map') as $peranSumber => $peranPortal) {
            if (in_array($peranSumber, $peranErp, true)) {
                return $peranPortal;
            }
        }

        return config('erp.default_role');
    }
}
