<?php

namespace App\Providers;

use App\Services\ReminderService;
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

        // Lonceng pengingat di navbar (tampil di setiap halaman setelah login).
        View::composer('partials.navbar', function ($view) {
            $view->with('bell', app(ReminderService::class)->bellFor(auth()->user()));
        });
    }
}
