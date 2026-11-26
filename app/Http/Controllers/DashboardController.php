<?php

namespace App\Http\Controllers;

use App\Services\ReminderService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ReportService $reports, ReminderService $reminders): View
    {
        $user = $request->user();

        // Kasir: hanya penjualannya sendiri hari ini, tanpa HPP/laba.
        if (! $user->isAdmin()) {
            return view('dashboard.kasir', [
                'today' => $reports->cashierToday($user),
                'lowStockProducts' => $reminders->lowStockProducts(5),
            ]);
        }

        return view('dashboard.admin', [
            'today' => $reports->summary(today(), today()),
            'month' => $reports->summary(today()->startOfMonth(), today()),
            'daily' => $reports->dailyTotals(today()->subDays(29), today()),
            'bestSellers' => $reports->bestSellers(today()->startOfMonth(), today(), 5),
            'payables' => $reminders->duePayables(5),
            'receivables' => $reminders->dueReceivables(5),
            'lowStockProducts' => $reminders->lowStockProducts(5),
        ]);
    }
}
