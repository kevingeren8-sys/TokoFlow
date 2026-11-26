<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        $user = $request->user();
        $lowStockProducts = Product::where('is_active', true)->lowStock()->orderBy('stock')->limit(5)->get();

        // Kasir: hanya penjualannya sendiri hari ini, tanpa HPP/laba.
        if (! $user->isAdmin()) {
            return view('dashboard.kasir', [
                'today' => $reports->cashierToday($user),
                'lowStockProducts' => $lowStockProducts,
            ]);
        }

        return view('dashboard.admin', [
            'today' => $reports->summary(today(), today()),
            'month' => $reports->summary(today()->startOfMonth(), today()),
            'daily' => $reports->dailyTotals(today()->subDays(29), today()),
            'bestSellers' => $reports->bestSellers(today()->startOfMonth(), today(), 5),
            'lowStockProducts' => $lowStockProducts,
        ]);
    }
}
