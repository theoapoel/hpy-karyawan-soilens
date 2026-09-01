<?php

namespace App\Http\Middleware;

use App\Services\Erp\ErpAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pastikan sesi ERP HPY milik pengguna masih berlaku.
 * Bila sudah berakhir, pengguna dikembalikan ke halaman masuk.
 */
class EnsureErpSession
{
    public function __construct(protected ErpAuthService $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return $next($request);
        }

        if ($this->auth->sesiMasihBerlaku()) {
            return $next($request);
        }

        $this->auth->logout();

        $pesan = 'Sesi Anda telah berakhir. Silakan masuk kembali.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $pesan], 401);
        }

        return redirect()->route('login')->with('warning', $pesan);
    }
}
