<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Services\ReportService;
use Illuminate\View\View;

// Laporan penjualan & estimasi laba kotor untuk rentang tanggal (khusus admin).
class ReportController extends Controller
{
    public function index(ReportRequest $request, ReportService $reports): View
    {
        $from = $request->fromDate();
        $to = $request->toDate();

        return view('reports.index', [
            'from' => $from,
            'to' => $to,
            'summary' => $reports->summary($from, $to),
            'daily' => $reports->dailyTotals($from, $to),
            'bestSellers' => $reports->bestSellers($from, $to),
            'paymentTypes' => $reports->salesByPaymentType($from, $to),
            'stockOutLosses' => $reports->stockOutLossByReason($from, $to),
            'presets' => [
                'Hari ini' => [today(), today()],
                '7 hari' => [today()->subDays(6), today()],
                'Bulan ini' => [today()->startOfMonth(), today()],
                'Bulan lalu' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
            ],
        ]);
    }
}
