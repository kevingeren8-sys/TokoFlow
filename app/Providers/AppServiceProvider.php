<?php

namespace App\Providers;

use App\Models\Product;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Angka di lonceng navbar: jumlah produk aktif yang stoknya menipis.
        View::composer('partials.navbar', function ($view) {
            $view->with('lowStockCount', Product::where('is_active', true)->lowStock()->count());
        });
    }
}
