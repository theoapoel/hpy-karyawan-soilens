<?php

namespace App\Exceptions;

use Exception;

/**
 * Kesalahan saat berkomunikasi dengan ERP HPY.
 */
class ErpException extends Exception
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?array $payload = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status ?? 0, $previous);
    }

    public static function koneksi(\Throwable $e): self
    {
        return new self(
            'Tidak dapat terhubung ke server ERP HPY. Periksa koneksi jaringan atau alamat server.',
            null,
            null,
            $e
        );
    }

    public static function kredensialSalah(): self
    {
        return new self('Email atau kata sandi salah.', 401);
    }

    public static function tidakBerwenang(): self
    {
        return new self('Sesi Anda telah berakhir atau Anda tidak memiliki izin untuk data ini.', 403);
    }

    public static function tidakDitemukan(string $keterangan = 'Data'): self
    {
        return new self("{$keterangan} tidak ditemukan di ERP HPY.", 404);
    }
}
