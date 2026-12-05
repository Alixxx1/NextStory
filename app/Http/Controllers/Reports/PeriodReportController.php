<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Support\PeriodReport;
use Illuminate\Http\Request;

// تقرير الفترة / الجرد المالي: كسبت ولا خسرت من يوم لحد يوم
class PeriodReportController extends Controller
{
    public function view()
    {
        return view('reports.period');
    }

    public function data(Request $request)
    {
        return response()->json(PeriodReport::build($request->query('from'), $request->query('to')));
    }
}
