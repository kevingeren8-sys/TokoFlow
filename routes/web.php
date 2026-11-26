<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\PayableController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductPriceController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Tamu (belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    // Khusus admin
    // (didaftarkan lebih dulu supaya /products/create tidak tertangkap oleh /products/{product})
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);

        Route::resource('categories', CategoryController::class)->except(['show', 'create']);

        Route::resource('products', ProductController::class)->only(['create', 'store', 'edit', 'update']);
        Route::put('/products/{product}/price', [ProductPriceController::class, 'update'])->name('products.price.update');

        Route::resource('suppliers', SupplierController::class)->except(['show', 'destroy']);

        // Barang masuk tidak bisa diedit atau dihapus.
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);

        // Barang keluar dan stok opname juga tidak bisa diedit atau dihapus.
        Route::resource('stock-outs', StockOutController::class)->only(['index', 'create', 'store', 'show']);
        Route::resource('stock-adjustments', StockAdjustmentController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');

        Route::get('/lookup/suppliers', [LookupController::class, 'suppliers'])->name('lookup.suppliers');

        Route::resource('customers', CustomerController::class)->except(['show', 'destroy']);

        // Void penjualan (dicek juga oleh SalePolicy).
        Route::post('/sales/{sale}/void', [SaleController::class, 'void'])->name('sales.void');

        // Utang, piutang, dan pengingat jatuh tempo
        Route::get('/payables', [PayableController::class, 'index'])->name('payables.index');
        Route::get('/payables/{payable}', [PayableController::class, 'show'])->name('payables.show');
        Route::post('/payables/{payable}/payments', [PayableController::class, 'storePayment'])->name('payables.payments.store');

        Route::get('/receivables', [ReceivableController::class, 'index'])->name('receivables.index');
        Route::get('/receivables/{receivable}', [ReceivableController::class, 'show'])->name('receivables.show');
        Route::post('/receivables/{receivable}/payments', [ReceivableController::class, 'storePayment'])->name('receivables.payments.store');

        Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });

    // Semua user yang sudah login (admin dan kasir)
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::view('/menu', 'menu')->name('menu'); // daftar semua menu untuk HP

    Route::resource('products', ProductController::class)->only(['index', 'show']);

    Route::get('/lookup/products', [LookupController::class, 'products'])->name('lookup.products');
    Route::get('/lookup/customers', [LookupController::class, 'customers'])->name('lookup.customers');

    // Kasir
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');

    // Riwayat penjualan: kasir hanya miliknya sendiri (SalePolicy).
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show')->can('view', 'sale');
    Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt')->can('view', 'sale');
});
