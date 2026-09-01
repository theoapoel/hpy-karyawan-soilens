<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class LeaveController extends Controller
{
    /** Halaman pengajuan dan persetujuan cuti. */
    public function index(): View
    {
        return view('hr.leave.index');
    }
}
