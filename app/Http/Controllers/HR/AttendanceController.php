<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /** Kalender kehadiran. */
    public function index(): View
    {
        return view('hr.attendance.index');
    }
}
