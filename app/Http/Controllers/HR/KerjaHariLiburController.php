<?php

namespace App\Http\Controllers\HR;

use App\Exceptions\ErpException;
use App\Http\Controllers\Controller;
use App\Services\Erp\KerjaHariLiburService;
use App\Support\LaporanKerjaLiburExcel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KerjaHariLiburController extends Controller
{
    public function index(): View
    {
        return view('hr.kerja-libur.index');
    }

    public function unduhExcel(Request $request, KerjaHariLiburService $layanan, LaporanKerjaLiburExcel $excel): StreamedResponse|RedirectResponse
    {
        $data = $request->validate([
            'dari' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'karyawan' => ['nullable', 'string', 'max:140'],
            'departemen' => ['nullable', 'string', 'max:140'],
        ]);

        $pengguna = $request->user();
        $target = $pengguna->bolehLihatSemua() ? ($data['karyawan'] ?? null) : $pengguna->employee_id;
        $departemen = ($pengguna->bolehLihatSemua() && ! $target) ? ($data['departemen'] ?? null) : null;

        if (! $pengguna->bolehLihatSemua() && ! $target) {
            abort(403, 'Akun Anda belum tertaut dengan data karyawan.');
        }

        $dari = Carbon::parse($data['dari']);
        $sampai = Carbon::parse($data['sampai']);

        if ($dari->diffInDays($sampai) > 366) {
            $sampai = $dari->copy()->addYear()->subDay();
        }

        try {
            $hasil = $layanan->tercache($dari, $sampai, $target ?: null, $departemen ?: null);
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
