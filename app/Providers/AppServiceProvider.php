<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use App\Models\Order;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

 
    public function boot()
    {
        // Share auth user with role to all Inertia pages
        Inertia::share([
            'auth' => function () {
                return [
                    'user' => Auth::user() ? Auth::user()->load('role') : null,
                ];
            },
            'pendingOrders' => fn () => Order::where('status', 'pending')->count(),
        ]);
    }
}
