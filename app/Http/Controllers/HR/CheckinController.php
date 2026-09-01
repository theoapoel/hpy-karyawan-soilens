<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class CheckinController extends Controller
{
    /** Halaman absensi masuk dan pulang. */
    public function index(): View
    {
        return view('hr.checkin.index');
    }
}
