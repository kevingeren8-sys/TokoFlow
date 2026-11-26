<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Stok opname. Tidak ada edit/hapus: koreksi dengan opname baru.
class StockAdjustmentController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');

        $adjustments = StockAdjustment::query()
            ->with(['product', 'user'])
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereLike('number', "%{$search}%")
                        ->orWhereHas('product', fn ($query) => $query->search($search));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('stock-adjustments.index', compact('adjustments', 'search'));
    }

    public function create(): View
    {
        return view('stock-adjustments.create', [
            'oldProduct' => Product::find(old('product_id')),
        ]);
    }

    public function store(StoreStockAdjustmentRequest $request, StockAdjustmentService $adjustmentService): RedirectResponse
    {
        $adjustment = $adjustmentService->create($request->validated(), $request->user());

        return redirect()->route('stock-adjustments.show', $adjustment)
            ->with('success', "Stok opname {$adjustment->number} berhasil disimpan.");
    }

    public function show(StockAdjustment $stockAdjustment): View
    {
        $stockAdjustment->load(['product', 'user', 'batchUsages.batch']);

        return view('stock-adjustments.show', ['adjustment' => $stockAdjustment]);
    }
}
