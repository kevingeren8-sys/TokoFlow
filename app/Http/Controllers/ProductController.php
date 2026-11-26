<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private ProductService $productService) {}

    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->input('search'),
            'category_id' => $request->input('category_id'),
            'status' => $request->input('status', 'aktif'),
            'low_stock' => $request->boolean('low_stock'),
        ];

        $products = Product::query()
            ->with('category')
            ->search($filters['search'])
            ->when($filters['category_id'], fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['status'] === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($filters['status'] === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->when($filters['low_stock'], fn ($query) => $query->lowStock())
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'priceHistories.user']);

        // Modal FIFO: batch tertua yang masih ada stoknya. Kalau stok habis, pakai modal terakhir.
        $currentCost = $product->currentCost();
        $cost = $currentCost ?? $product->lastCost();

        return view('products.show', [
            'product' => $product,
            'cost' => $cost,
            'isLastCost' => $currentCost === null && $cost !== null,
            'batches' => $product->batches()->availableFifo()->with(['purchaseItem', 'stockAdjustment'])->get(),
            'recentMovements' => $product->stockMovements()
                ->with(['user', 'purchase', 'sale', 'stockOut', 'stockAdjustment'])
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('products.create', [
            'categories' => Category::orderBy('name')->get(),
            'units' => config('toko.units'),
            'nextCode' => $this->productService->nextAutoCode(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = $this->productService->create($request->validated());

        return redirect()->route('products.show', $product)
            ->with('success', "Produk berhasil ditambahkan dengan kode {$product->code}.");
    }

    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'units' => config('toko.units'),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->productService->update($product, $request->validated());

        return redirect()->route('products.show', $product)->with('success', 'Produk berhasil diperbarui.');
    }
}
