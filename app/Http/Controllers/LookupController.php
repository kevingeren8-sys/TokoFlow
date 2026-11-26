<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Pencarian dengan mengetik (dipakai oleh JavaScript di form), hasilnya JSON.
class LookupController extends Controller
{
    public function products(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->input('q'));

        if ($keyword === '') {
            return response()->json([]);
        }

        // Hanya produk aktif yang bisa dicari.
        $baseQuery = Product::query()->where('is_active', true);

        // Hasil scan barcode: kalau kodenya persis sama, langsung kembalikan produk itu saja.
        $exact = (clone $baseQuery)->where('code', strtoupper($keyword))->get();

        $products = $exact->isNotEmpty()
            ? $exact
            : (clone $baseQuery)->search($keyword)->orderBy('name')->limit(10)->get();

        return response()->json($products->map(fn (Product $product) => [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'unit' => $product->unit,
            'selling_price' => $product->selling_price,
            'stock' => $product->stock,
            'last_cost' => $request->user()->isAdmin() ? $product->lastCost() : null,
        ]));
    }

    public function suppliers(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->input('q'));

        if ($keyword === '') {
            return response()->json([]);
        }

        $suppliers = Supplier::where('is_active', true)->search($keyword)->orderBy('name')->limit(10)->get();

        return response()->json($suppliers->map(fn (Supplier $supplier) => [
            'id' => $supplier->id,
            'name' => $supplier->name,
            'phone' => $supplier->phone,
        ]));
    }
}
