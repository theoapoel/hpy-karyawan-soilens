<?php

namespace App\Http\Controllers\HR;

use App\Exceptions\ErpException;
use App\Http\Controllers\Controller;
use App\Services\Erp\LaporanKehadiranService;
use App\Support\LaporanKehadiranExcel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
        // Periode: rentang tanggal (dari–sampai), atau bulan+tahun untuk sebulan penuh.
        $data = $request->validate([
            'bulan' => ['nullable', 'required_without:dari', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'required_without:dari', 'integer', 'between:2000,2100'],
            'dari' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'sampai' => ['nullable', 'required_with:dari', 'date_format:Y-m-d', 'after_or_equal:dari', 'before_or_equal:2100-12-31'],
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

        if (! empty($data['dari'])) {
            $dari = Carbon::parse($data['dari'])->startOfDay();
            $sampai = Carbon::parse($data['sampai'])->startOfDay();
            $maks = max(1, (int) config('laporan_kehadiran.rentang_maks_hari', 92));

            abort_if($dari->diffInDays($sampai) >= $maks, 422, "Rentang tanggal paling lama {$maks} hari.");
        } else {
            $dari = Carbon::create((int) $data['tahun'], (int) $data['bulan'], 1)->startOfDay();
            $sampai = $dari->copy()->endOfMonth()->startOfDay();
        }

        try {
            $hasil = $laporan->tercache($dari, $sampai, $target ?: null, $departemen ?: null, $data['sumber'] ?? null);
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
