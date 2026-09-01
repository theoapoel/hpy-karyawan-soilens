<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Services\Erp\EmployeeService;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(protected EmployeeService $karyawan) {}

    /** Daftar karyawan. */
    public function index(): View
    {
        abort_unless(auth()->user()->bolehLihatSemua(), 403, 'Anda hanya dapat melihat data Anda sendiri.');

        return view('hr.employees.index');
    }

    /** Formulir tambah karyawan. */
    public function create(): View
    {
        abort_unless(auth()->user()->isHrManager(), 403, 'Hanya Manajer HR yang dapat menambah karyawan.');

        return view('hr.employees.form', ['employeeId' => null]);
    }

    /** Formulir ubah karyawan. */
    public function edit(string $id): View
    {
        abort_unless(auth()->user()->isHrManager(), 403, 'Hanya Manajer HR yang dapat mengubah data karyawan.');

        return view('hr.employees.form', ['employeeId' => $id]);
    }

    /** Detail satu karyawan. */
    public function show(string $id): View
    {
        $pengguna = auth()->user();

        abort_unless(
            $pengguna->bolehLihatSemua() || $pengguna->employee_id === $id,
            403,
            'Anda hanya dapat melihat data Anda sendiri.',
        );

        return view('hr.employees.show', [
            'karyawan' => $this->karyawan->detail($id),
        ]);
    }

    /** Halaman profil karyawan yang sedang masuk. */
    public function profilSaya(): View
    {
        $pengguna = auth()->user();

        abort_unless($pengguna->punyaDataKaryawan(), 404, 'Akun Anda belum tertaut dengan data karyawan.');

        return view('hr.employees.show', [
            'karyawan' => $this->karyawan->detail($pengguna->employee_id),
            'profilSendiri' => true,
        ]);
    }
}
