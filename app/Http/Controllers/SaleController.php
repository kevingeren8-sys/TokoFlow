<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Http\Requests\VoidSaleRequest;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    /**
     * Riwayat penjualan: kasir hanya melihat penjualannya sendiri, admin melihat semua.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $filters = [
            'search' => $request->input('search'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'status' => $request->input('status'),
            'user_id' => $user->isAdmin() ? $request->input('user_id') : null,
        ];

        $sales = Sale::query()
            ->with('user')
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->when($filters['user_id'], fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($filters['search'], fn ($query, $search) => $query->whereLike('number', "%{$search}%"))
            ->when($filters['date_from'], fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'], fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['status'], fn ($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'filters' => $filters,
            'statuses' => SaleStatus::cases(),
            'cashiers' => $user->isAdmin() ? User::orderBy('name')->get() : collect(),
        ]);
    }

    public function show(Sale $sale): View
    {
        $sale->load(['user', 'items', 'voidedBy']);

        return view('sales.show', compact('sale'));
    }

    public function receipt(Sale $sale): View
    {
        $sale->load(['user', 'items']);

        return view('sales.receipt', compact('sale'));
    }

    public function void(VoidSaleRequest $request, Sale $sale, SaleService $saleService): RedirectResponse
    {
        $saleService->void($sale, $request->validated('reason'), $request->user());

        return redirect()->route('sales.show', $sale)
            ->with('success', "Penjualan {$sale->number} dibatalkan. Stok sudah dikembalikan.");
    }
}
