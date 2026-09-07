<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class LeaveAllocationController extends Controller
{
    /** Halaman alokasi (jatah) cuti dari ERP HPY. */
    public function index(): View
    {
        return view('hr.leave-allocation.index');
    }
}
