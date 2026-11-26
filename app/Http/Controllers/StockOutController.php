<?php

namespace App\Http\Controllers;

use App\Enums\StockOutReason;
use App\Http\Requests\StoreStockOutRequest;
use App\Models\Product;
use App\Models\StockOut;
use App\Services\StockOutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Barang keluar. Tidak ada edit/hapus: kesalahan dikoreksi lewat stok opname.
class StockOutController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->input('search'),
            'reason' => $request->input('reason'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];

        $stockOuts = StockOut::query()
            ->with('product')
            ->when($filters['search'], function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereLike('number', "%{$search}%")
                        ->orWhereHas('product', fn ($query) => $query->search($search));
                });
            })
            ->when($filters['reason'], fn ($query, $reason) => $query->where('reason', $reason))
            ->when($filters['date_from'], fn ($query, $date) => $query->whereDate('out_date', '>=', $date))
            ->when($filters['date_to'], fn ($query, $date) => $query->whereDate('out_date', '<=', $date))
            ->orderByDesc('out_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('stock-outs.index', [
            'stockOuts' => $stockOuts,
            'filters' => $filters,
            'reasons' => StockOutReason::cases(),
        ]);
    }

    public function create(): View
    {
        return view('stock-outs.create', [
            'reasons' => StockOutReason::cases(),
            'oldProduct' => Product::find(old('product_id')),
        ]);
    }

    public function store(StoreStockOutRequest $request, StockOutService $stockOutService): RedirectResponse
    {
        $stockOut = $stockOutService->create($request->validated(), $request->user());

        return redirect()->route('stock-outs.show', $stockOut)
            ->with('success', "Barang keluar {$stockOut->number} berhasil disimpan dan stok sudah berkurang.");
    }

    public function show(StockOut $stockOut): View
    {
        $stockOut->load(['product', 'user', 'batchUsages.batch']);

        return view('stock-outs.show', compact('stockOut'));
    }
}
