<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CcmsTarget;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use App\Models\ProductInformation;
use App\Models\AuditLog;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // RBAC check dito
        if (!in_array($user->role?->name, ['admin', 'supervisor', 'cashier'])) {
            abort(403, 'Unauthorized');
        }

        // para to sa monthly target
        $currentMonth = Carbon::now()->format('Y-m');
        $targetAmount = CcmsTarget::where('month', $currentMonth)->sum('target');

        // Monthly Sales
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth   = Carbon::now()->endOfMonth();
        $monthlysales = Order::where('status', 'paid')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');
            
        // Daily Sales
        $dailySales = Order::whereDate('created_at', now()->toDateString())
            ->where('status', 'paid')
            ->sum('total_amount');


        // Pending Orders Sales
        $pendingOrders = Order::where('status', 'pending')->count();

        // Daily breakdown for line chart
        $period = Carbon::parse($startOfMonth)->daysUntil($endOfMonth);

        $salesPerDayRaw = Order::selectRaw('DATE(created_at) as date, SUM(total_amount) as total')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->where('status', 'paid')
            ->groupBy('date')
            ->pluck('total', 'date'); // key = date, value = total

        $salesPerDay = collect($period)->map(function ($date) use ($salesPerDayRaw) {
            return [
                'date' => $date->format('M d'),
                'total' => (float) ($salesPerDayRaw[$date->toDateString()] ?? 0),
            ];
        });

        $bestSellers = DB::table('order_items')
            ->join('selling_products', 'order_items.product_id', '=', 'selling_products.id')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.status', 'paid') // filter paid orders
            ->select('selling_products.name', DB::raw('SUM(order_items.quantity) as total_sold'))
            ->groupBy('selling_products.name')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        $criticalProducts = ProductInformation::whereColumn('qty', '<', 'critical_stacks')
            ->where('isActive', true)
            ->get()
            ->map(function($product) {
                return [
                    'name' => $product->name,
                    'qty' => $product->qty,
                    'critical_stacks' => $product->critical_stacks,
                ];
            });
        
            $recentAudits = AuditLog::with('user')
            ->latest()
            ->take(10)
            ->get()
            ->map(function($audit) {
                return [
                    'id' => $audit->id,
                    'action' => $audit->action,
                    'description' => $audit->description,
                    'user_name' => $audit->user->name ?? 'System',
                    'created_at' => $audit->created_at,
                    'time_ago' => $audit->created_at->diffForHumans(),
                ];
            });
        
            // Today's Activity Stats
            $todayStats = AuditLog::whereDate('created_at', today())
                ->selectRaw('action, count(*) as count')
                ->groupBy('action')
                ->get()
                ->pluck('count', 'action');

        return Inertia::render('Dashboard', [
            'targetAmount' => $targetAmount,
            'monthlysales' => $monthlysales,
            'pendingOrders'=> $pendingOrders,
            'dailySales' => $dailySales,
            'salesPerDay'=> $salesPerDay,
            'bestSellers'  => $bestSellers,
            'criticalProducts' => $criticalProducts,

            'recentAudits' => $recentAudits,
            'todayStats' => [
            'created' => $todayStats['created'] ?? 0,
            'updated' => $todayStats['updated'] ?? 0,
            'deleted' => $todayStats['deleted'] ?? 0,
            ],
        ]);
    }

}
