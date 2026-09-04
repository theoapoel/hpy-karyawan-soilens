<?php

namespace App\Http\Controllers\HR;

use App\Exceptions\ErpException;
use App\Http\Controllers\Controller;
use App\Services\Erp\UlangTahunService;
use App\Support\LaporanUlangTahunExcel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UlangTahunController extends Controller
{
    /** Laporan ulang tahun karyawan. */
    public function index(): View
    {
        return view('hr.ulang-tahun.index');
    }

    /** Unduh daftar ulang tahun setahun (khusus HR, karena memuat tanggal lahir dan usia). */
    public function unduhExcel(Request $request, UlangTahunService $layanan, LaporanUlangTahunExcel $excel): StreamedResponse|RedirectResponse
    {
        abort_unless($request->user()->bolehLihatSemua(), 403, 'Unduhan ini khusus untuk tim HR.');

        $data = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'departemen' => ['nullable', 'string', 'max:140'],
        ]);

        $tahun = (int) ($data['tahun'] ?? now()->year);
        $bulan = (int) ($data['bulan'] ?? now()->month);
        $departemen = $data['departemen'] ?? null;

        try {
            $ikhtisar = $layanan->tahunan($tahun, $departemen ?: null);
        } catch (ErpException $e) {
            return back()->with('error', 'Laporan tidak dapat diunduh: '.$e->getMessage());
        }

        $penulis = $excel->buat($ikhtisar, $tahun, $bulan, $departemen ?: null);

        return response()->streamDownload(
            fn () => $penulis->save('php://output'),
            $excel->namaBerkas($tahun, $departemen ?: null),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }
}
