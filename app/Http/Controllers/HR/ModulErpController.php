<?php

namespace App\Http\Controllers\HR;

use App\Exceptions\ErpException;
use App\Http\Controllers\Controller;
use App\Services\Erp\ModulErpService;
use Illuminate\View\View;

/**
 * Halaman modul ERP generik (Performance, Recruitment, Lifecycle,
 * Training, Loans). Perilaku tiap modul dibaca dari config/modul_erp.php.
 */
class ModulErpController extends Controller
{
    public function __construct(protected ModulErpService $layanan) {}

    /** Daftar dokumen sebuah modul. */
    public function index(string $modul): View
    {
        $konfig = $this->konfigAtau404($modul);

        return view('hr.modul.index', ['konfig' => $konfig]);
    }

    /** Halaman detail satu dokumen. */
    public function show(string $modul, string $nomor): View
    {
        $konfig = $this->konfigAtau404($modul);

        try {
            $dokumen = $this->layanan->detail($konfig, $nomor);
        } catch (ErpException $e) {
            abort(404, $e->getMessage());
        }

        $pengguna = auth()->user();

        // Karyawan biasa hanya boleh membuka dokumen miliknya sendiri.
        if (
            ! $pengguna->bolehLihatSemua()
            && ! empty($konfig['milik_karyawan'])
            && ($dokumen[$konfig['milik_karyawan']] ?? null) !== $pengguna->employee_id
        ) {
            abort(403, 'Anda tidak memiliki akses ke dokumen ini.');
        }

        return view('hr.modul.show', [
            'konfig' => $konfig,
            'dokumen' => $dokumen,
            'terkait' => $this->layanan->terkait($konfig, $nomor),
        ]);
    }

    protected function konfigAtau404(string $modul): array
    {
        $konfig = ModulErpService::konfigurasi($modul);

        abort_if(! $konfig, 404);
        abort_if(! ModulErpService::bolehLihat(auth()->user(), $konfig), 403, 'Modul ini tidak tersedia untuk peran Anda atau pada server ERP HPY yang sedang aktif.');

        return $konfig;
    }
}
