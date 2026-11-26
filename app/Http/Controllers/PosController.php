<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// Halaman kasir (point of sale).
class PosController extends Controller
{
    public function index(): View
    {
        // Kalau checkout gagal, isi keranjang ditampilkan lagi dengan harga terbaru dari database.
        $oldItems = old('items', []);
        $oldProducts = Product::whereIn('id', collect($oldItems)->pluck('product_id')->filter())->get()->keyBy('id');

        return view('pos.index', [
            'oldItems' => $oldItems,
            'oldProducts' => $oldProducts,
            'oldCustomer' => Customer::find(old('customer_id')),
            'defaultDueDate' => today()->addDays(config('toko.receivable_days'))->toDateString(),
        ]);
    }

    public function store(CheckoutRequest $request, SaleService $saleService): RedirectResponse
    {
        $sale = $saleService->checkout($request->validated(), $request->user());

        return redirect()->route('sales.receipt', $sale)
            ->with('success', "Penjualan {$sale->number} berhasil disimpan.");
    }
}
