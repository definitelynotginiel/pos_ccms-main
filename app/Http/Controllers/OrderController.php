<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Illuminate\Support\Facades\Crypt;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $orders = Order::with('user', 'updatedBy', 'items.product')
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('transaction_code', 'like', "%{$search}%")                   
                    ->orWhere('updated_by', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10);

        $orders->getCollection()->transform(function ($order) {
            $order->encrypted_id = Crypt::encryptString($order->id);
            return $order;
        });

        // --- Stats ---
        $pendingOrders = Order::where('status', 'pending')->count();

        $dailySales = Order::whereDate('created_at', now()->toDateString())
            ->where('status', 'paid')
            ->sum('total_amount');

        $assessedToday = Order::whereDate('created_at', now()->toDateString())
            ->whereIn('status', ['paid', 'cancelled', 'void'])
        ->count();

        return Inertia::render('orders/Index', [
            'orders' => $orders,
            'filters' => $request->only('search'),
            'stats' => [
                'pendingOrders' => $pendingOrders,
                'dailySales' => $dailySales,
                'assessedToday' => $assessedToday,
            ],
            // Pass user role to frontend
            'userRole' => Auth::user()->role?->name,
        ]);
    }

    public function dailySales(Request $request)
{
    // Get date from request or default to today
    $date = $request->get('date', now()->toDateString());
    $previousDate = date('Y-m-d', strtotime($date . ' -1 day'));

    // Today's sales with pagination
    $sales = Order::with('user', 'items.product', 'updatedBy')
        ->whereDate('created_at', $date)
        ->where('status', 'paid')
        ->orderBy('created_at', 'desc')
        ->paginate(20)
        ->withQueryString(); // Preserve query parameters

    // ADD THIS: Encrypt order IDs
    $sales->getCollection()->transform(function ($order) {
        $order->encrypted_id = Crypt::encryptString($order->id);
        return $order;
    });

    // Previous day sales summary
    $previousDaySales = Order::whereDate('created_at', $previousDate)
        ->where('status', 'paid')
        ->get();

    $previousDayTotal = $previousDaySales->sum('total_amount');
    $previousDayCount = $previousDaySales->count();

    // Today's summary
    $todayTotal = $sales->sum('total_amount');
    $todayCount = $sales->count();

    // Stats for comparison
    $stats = [
        'today' => [
            'date' => $date,
            'total_sales' => $todayTotal,
            'order_count' => $todayCount,
        ],
        'previous_day' => [
            'date' => $previousDate,
            'total_sales' => $previousDayTotal,
            'order_count' => $previousDayCount,
        ],
        'comparison' => [
            'sales_change' => $previousDayTotal > 0 ? 
                (($todayTotal - $previousDayTotal) / $previousDayTotal) * 100 : 0,
            'orders_change' => $previousDayCount > 0 ? 
                (($todayCount - $previousDayCount) / $previousDayCount) * 100 : 0,
        ]
    ];

    return Inertia::render('orders/DailySales', [
        'sales' => $sales,
        'stats' => $stats,
        'filters' => ['date' => $date],
        'userRole' => Auth::user()->role?->name,
    ]);
}


    public function show($id)
    {
        $order = Order::with('user', 'updatedBy', 'items.product')->findOrFail($id);
        return Inertia::render('orders/Show', [
            'order' => $order,
            // Pass user role to frontend
            'userRole' => Auth::user()->role?->name,
        ]);
    }

    public function updateStatus(Request $request, $id)
{
    $order = Order::findOrFail($id);
    
    // Check if user is trying to cancel/void an order
    if ($request->status === 'cancelled') {
        // Only admin and supervisor can void orders
        $userRole = Auth::user()->role?->name;
        if (!in_array($userRole, ['admin', 'supervisor'])) {
            return redirect()->back()->withErrors(['error' => 'You do not have permission to void orders.']);
        }
    }
    
    // Validate the request
    $validated = $request->validate([
        'status' => 'required|in:paid,cancelled',
        'original_amount' => 'nullable|numeric|min:0',
        'total_amount' => 'nullable|numeric|min:0',
        'discount_type' => 'nullable|in:none,percentage,fixed',
        'discount_value' => 'nullable|numeric|min:0',
        'discount_amount' => 'nullable|numeric|min:0',
    ]);
    
    // Update order status
    $order->status = $validated['status'];
    $order->updated_by = Auth::user()->id;
    
    // Save discount details for paid orders
    if ($validated['status'] === 'paid') {
        // Store original amount if discount was applied
        if (isset($validated['discount_amount']) && $validated['discount_amount'] > 0) {
            $order->original_amount = $validated['original_amount'];
            $order->discount_type = $validated['discount_type'];
            $order->discount_value = $validated['discount_value'];
            $order->discount_amount = $validated['discount_amount'];
        }
        
        // Always update total_amount for paid orders
        if (isset($validated['total_amount'])) {
            $order->total_amount = $validated['total_amount'];
        }
    }
    
    $order->save();

    return redirect()->route('orders.index')->with('success', 'Order status updated.');
}

public function items($id)
{
    $order = Order::with('items.product')->findOrFail(Crypt::decryptString($id));

    return response()->json([
        'items' => $order->items
    ]);
}

}