<?php

namespace App\Support;

use Livewire\Mechanisms\HandleRequests\HandleRequests;

/**
 * Aplikasi dapat dipasang pada sub-direktori, misalnya
 * http://localhost/hpy_employee/public.
 *
 * Secara bawaan Livewire mengirim alamat pembaruan sebagai "/livewire/update"
 * yang dihitung dari akar domain, sehingga permintaan jatuh ke alamat yang
 * keliru. Kelas ini mengubahnya menjadi alamat lengkap berdasarkan APP_URL.
 */
class LivewireSubDirektori extends HandleRequests
{
    public function getUpdateUri()
    {
        $uri = parent::getUpdateUri();

        // Sudah lengkap (mengandung skema) - biarkan apa adanya.
        if (str_starts_with($uri, 'http://') || str_starts_with($uri, 'https://')) {
            return $uri;
        }

        return rtrim(config('app.url'), '/').$uri;
    }
}
