<?php

namespace App\Providers;

use App\Models\ContactMessage;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        // Jumlah item keranjang untuk badge di navbar.
        View::composer('partials.navbar', function ($view) {
            $user = auth()->user();
            $view->with('cartCount', $user ? (int) $user->cartItems()->sum('quantity') : 0);
        });

        // Badge notifikasi di sidebar admin.
        View::composer('layouts.admin', function ($view) {
            $view->with('adminBadges', [
                'orders' => Order::where('status', 'waiting_verification')->count(),
                'messages' => ContactMessage::whereNull('read_at')->count(),
            ]);
        });
    }
}
