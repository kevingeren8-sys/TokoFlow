<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProductPriceRequest;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;

class ProductPriceController extends Controller
{
    public function update(UpdateProductPriceRequest $request, Product $product, ProductService $productService): RedirectResponse
    {
        $changed = $productService->changePrice($product, $request->integer('selling_price'), $request->user());

        if (! $changed) {
            return back()->with('error', 'Harga jual sama dengan harga sekarang, tidak ada yang diubah.');
        }

        return back()->with('success', 'Harga jual berhasil diubah dan dicatat di riwayat harga.');
    }
}
