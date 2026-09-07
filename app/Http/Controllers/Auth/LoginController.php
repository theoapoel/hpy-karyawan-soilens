<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\ErpException;
use App\Http\Controllers\Controller;
use App\Services\Erp\ErpAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(protected ErpAuthService $auth) {}

    /** Tampilkan halaman masuk. */
    public function tampilkan(): View
    {
        return view('auth.login');
    }

    /** Proses masuk memakai akun ERP HPY. */
    public function masuk(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'string', 'max:140'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        try {
            $pengguna = $this->auth->login(
                trim($kredensial['email']),
                $kredensial['password'],
                $request->boolean('remember'),
            );
        } catch (ErpException $e) {
            throw ValidationException::withMessages(['email' => $e->getMessage()]);
        }

        return redirect()
            ->intended(route('dashboard'))
            ->with('success', 'Selamat datang, '.$pengguna->namaTampilan().'.');
    }

    /** Keluar dari portal dan mengakhiri sesi di ERP HPY. */
    public function keluar(): RedirectResponse
    {
        $this->auth->logout();

        return redirect()->route('login')->with('success', 'Anda telah keluar.');
    }
}
