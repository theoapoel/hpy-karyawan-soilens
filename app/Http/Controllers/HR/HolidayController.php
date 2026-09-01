<?php

namespace App\Http\Controllers\HR;

use App\Exceptions\ErpException;
use App\Http\Controllers\Controller;
use App\Services\Erp\HolidayService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function __construct(protected HolidayService $libur) {}

    /** Daftar hari libur satu tahun. */
    public function index(Request $request): View
    {
        $tahun = (int) $request->integer('tahun', (int) now()->year);
        $daftar = [];
        $galat = null;

        try {
            $daftar = $this->libur->tahunan($tahun);
        } catch (ErpException $e) {
            $galat = $e->getMessage();
        }

        return view('hr.holiday.index', compact('daftar', 'tahun', 'galat'));
    }
}
