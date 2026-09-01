<?php

namespace App\Auth;

use App\Exceptions\ErpException;
use App\Services\Erp\ErpAuthService;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Log;

/**
 * Penyedia pengguna yang memvalidasi kredensial ke server ERP HPY,
 * bukan ke kata sandi yang tersimpan secara lokal.
 */
class ErpUserProvider extends EloquentUserProvider
{
    /**
     * Cari pengguna berdasarkan kredensial. Bila belum pernah masuk ke
     * portal, catatan lokal dibuat setelah kredensial tervalidasi.
     */
    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $email = $credentials['email'] ?? null;

        if (! $email) {
            return null;
        }

        return $this->createModel()->newQuery()->where('email', $email)->first();
    }

    /**
     * Validasi kredensial ke ERP HPY. Bila berhasil, sesi ERP tersimpan pada
     * session Laravel dan data pengguna lokal disegarkan.
     */
    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $email = $credentials['email'] ?? $user->getAuthIdentifierName();
        $password = $credentials['password'] ?? null;

        if (! $password) {
            return false;
        }

        try {
            app(ErpAuthService::class)->login($email, $password);

            return true;
        } catch (ErpException $e) {
            Log::info('Validasi kredensial ERP HPY gagal untuk '.$email.': '.$e->getMessage());

            return false;
        }
    }

    /**
     * Portal tidak menyimpan kata sandi, sehingga tidak ada proses
     * pembaruan hash yang perlu dilakukan.
     */
    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
        //
    }
}
