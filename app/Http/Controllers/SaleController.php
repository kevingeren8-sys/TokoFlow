<?php

namespace App\Http\Controllers;

use App\Enums\SalePaymentType;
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
            'payment_type' => $request->input('payment_type'),
            'user_id' => $user->isAdmin() ? $request->input('user_id') : null,
        ];

        $sales = Sale::query()
            ->with(['user', 'customer'])
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->when($filters['user_id'], fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($filters['search'], function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereLike('number', "%{$search}%")
                        ->orWhereHas('customer', fn ($query) => $query->whereLike('name', "%{$search}%"));
                });
            })
            ->when($filters['date_from'], fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'], fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['status'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['payment_type'], fn ($query, $type) => $query->where('payment_type', $type))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'filters' => $filters,
            'statuses' => SaleStatus::cases(),
            'paymentTypes' => SalePaymentType::cases(),
            'cashiers' => $user->isAdmin() ? User::orderBy('name')->get() : collect(),
        ]);
    }

    public function show(Sale $sale): View
    {
        $sale->load(['user', 'customer', 'items', 'receivable', 'voidedBy']);

        return view('sales.show', compact('sale'));
    }

    public function receipt(Sale $sale): View
    {
        $sale->load(['user', 'customer', 'items', 'receivable']);

        return view('sales.receipt', compact('sale'));
    }

    public function void(VoidSaleRequest $request, Sale $sale, SaleService $saleService): RedirectResponse
    {
        $saleService->void($sale, $request->validated('reason'), $request->user());

        return redirect()->route('sales.show', $sale)
            ->with('success', "Penjualan {$sale->number} dibatalkan. Stok sudah dikembalikan.");
    }
}
