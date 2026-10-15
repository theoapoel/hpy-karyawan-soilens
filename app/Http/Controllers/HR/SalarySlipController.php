<?php

namespace App\Http\Controllers\HR;

use App\Exceptions\ErpException;
use App\Http\Controllers\Controller;
use App\Services\Erp\SalarySlipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SalarySlipController extends Controller
{
    public function __construct(protected SalarySlipService $slip) {}

    /** Daftar slip gaji milik pengguna. */
    public function index(): View
    {
        $pengguna = auth()->user();
        $daftar = [];
        $galat = null;

        if ($pengguna->punyaDataKaryawan()) {
            try {
                $daftar = $this->slip->daftar($pengguna->employee_id);
            } catch (ErpException $e) {
                $galat = $e->getMessage();
            }
        }

        return view('hr.salary-slip.index', compact('daftar', 'galat'));
    }

    /** Rincian satu slip gaji. */
    public function show(string $nomor): View
    {
        $slip = $this->slip->detail($nomor);

        $this->pastikanMilikSendiri($slip['employee'] ?? null);

        return view('hr.salary-slip.show', compact('slip'));
    }

    /** Unduh slip gaji dalam bentuk PDF; ?cetak=1 membukanya di peramban untuk dicetak. */
    public function unduh(string $nomor): Response|RedirectResponse
    {
        try {
            $slip = $this->slip->detail($nomor);
            $this->pastikanMilikSendiri($slip['employee'] ?? null);

            $pdf = $this->slip->unduhPdf($nomor);
        } catch (ErpException $e) {
            return back()->with('error', 'Slip gaji tidak dapat diunduh: '.$e->getMessage());
        }

        $namaBerkas = 'Slip-Gaji-'.preg_replace('/[^A-Za-z0-9._-]+/', '-', $nomor).'.pdf';
        $disposisi = request()->boolean('cetak') ? 'inline' : 'attachment';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposisi.'; filename="'.$namaBerkas.'"',
        ]);
    }

    /** Karyawan biasa hanya boleh membuka slip gajinya sendiri. */
    protected function pastikanMilikSendiri(?string $employeeId): void
    {
        $pengguna = auth()->user();

        abort_unless(
            $pengguna->bolehLihatSemua() || ($employeeId && $employeeId === $pengguna->employee_id),
            403,
            'Anda hanya dapat membuka slip gaji milik Anda sendiri.',
        );
    }
}
