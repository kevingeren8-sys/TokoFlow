<?php

namespace App\Http\Controllers;

use App\Enums\PaymentType;
use App\Http\Requests\StorePurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Barang masuk. Tidak ada edit/hapus: kesalahan dikoreksi lewat stok opname.
class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->input('search'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'payment_type' => $request->input('payment_type'),
        ];

        $purchases = Purchase::query()
            ->with(['supplier', 'payable'])
            ->withCount('items')
            ->when($filters['search'], function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->whereLike('number', "%{$search}%")
                        ->orWhereLike('invoice_number', "%{$search}%")
                        ->orWhereHas('supplier', fn ($query) => $query->whereLike('name', "%{$search}%"));
                });
            })
            ->when($filters['date_from'], fn ($query, $date) => $query->whereDate('purchase_date', '>=', $date))
            ->when($filters['date_to'], fn ($query, $date) => $query->whereDate('purchase_date', '<=', $date))
            ->when($filters['payment_type'], fn ($query, $type) => $query->where('payment_type', $type))
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('purchases.index', [
            'purchases' => $purchases,
            'filters' => $filters,
            'paymentTypes' => PaymentType::cases(),
        ]);
    }

    public function create(): View
    {
        // Kalau validasi gagal, isi form lama ditampilkan lagi (nama supplier dan produk perlu dicari ulang).
        $oldItems = old('items', []);
        $oldProducts = Product::whereIn('id', collect($oldItems)->pluck('product_id')->filter())->get()->keyBy('id');

        return view('purchases.create', [
            'oldSupplier' => Supplier::find(old('supplier_id')),
            'oldItems' => $oldItems,
            'oldProducts' => $oldProducts,
            'defaultDueDate' => today()->addDays(config('toko.payable_days'))->toDateString(),
        ]);
    }

    public function store(StorePurchaseRequest $request, PurchaseService $purchaseService): RedirectResponse
    {
        $purchase = $purchaseService->create($request->validated(), $request->user());

        $redirect = redirect()->route('purchases.show', $purchase)
            ->with('success', "Barang masuk {$purchase->number} berhasil disimpan dan stok sudah bertambah.");

        // Peringatan kalau harga jual produk lebih rendah dari modal yang baru masuk.
        $belowCost = $purchase->items()->with('product')->get()
            ->filter(fn ($item) => $item->product->selling_price < $item->unit_cost)
            ->unique('product_id')
            ->map(fn ($item) => ['id' => $item->product->id, 'name' => $item->product->name])
            ->values()
            ->all();

        if (! empty($belowCost)) {
            $redirect->with('below_cost_products', $belowCost);
        }

        return $redirect;
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['supplier', 'user', 'items.product', 'payable']);

        return view('purchases.show', compact('purchase'));
    }
}
