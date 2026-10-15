<?php

namespace App\Http\Controllers\HR;

use App\Exceptions\ErpException;
use App\Http\Controllers\Controller;
use App\Services\Erp\LaporanKehadiranService;
use App\Support\LaporanKehadiranExcel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    /** Kalender kehadiran. */
    public function index(): View
    {
        return view('hr.attendance.index');
    }

    /** Laporan kehadiran bulanan (matriks karyawan × tanggal). */
    public function laporan(): View
    {
        return view('hr.attendance.laporan');
    }

    /** Unduh laporan kehadiran bulanan dalam format Excel. */
    public function unduhExcel(
        Request $request,
        LaporanKehadiranService $laporan,
        LaporanKehadiranExcel $excel,
    ): StreamedResponse|RedirectResponse {
        $data = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'karyawan' => ['nullable', 'string', 'max:140'],
            'departemen' => ['nullable', 'string', 'max:140'],
            'sumber' => ['nullable', 'in:mesin,selain'],
        ]);

        $pengguna = $request->user();

        // Karyawan biasa hanya boleh mengunduh laporan miliknya sendiri.
        $target = $pengguna->bolehLihatSemua() ? ($data['karyawan'] ?? null) : $pengguna->employee_id;
        $departemen = ($pengguna->bolehLihatSemua() && ! $target) ? ($data['departemen'] ?? null) : null;

        if (! $pengguna->bolehLihatSemua() && ! $target) {
            abort(403, 'Akun Anda belum tertaut dengan data karyawan.');
        }

        try {
            $hasil = $laporan->tercache((int) $data['tahun'], (int) $data['bulan'], $target ?: null, $departemen ?: null, $data['sumber'] ?? null);
        } catch (ErpException $e) {
            return back()->with('error', 'Laporan tidak dapat diunduh: '.$e->getMessage());
        }

        $penulis = $excel->buat($hasil);

        return response()->streamDownload(
            fn () => $penulis->save('php://output'),
            $excel->namaBerkas($hasil),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }
}
