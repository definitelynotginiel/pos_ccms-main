<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Menus;
use App\Models\SellingProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;

class KioskController extends Controller
{
    /**
     * Display menus with active products for kiosk
     */
    public function index()
    {
        $menus = Menus::with(['sellingProducts' => function($query) {
            $query->where('isActive', true);
        }])
        ->where('isActive', true)
        ->get();

        // Get promo products specifically from "Craeyra's Promo" menu (ID: 6)
        // $promoProducts = SellingProduct::where('menus_id', 6) // Using the ID you mentioned
        //     ->where('isActive', true)
        //     ->get();

        $promoMenu = Menus::where('slug', 'czaeyras-promo')
        ->where('isActive', true)
        ->first();

        $promoProducts = $promoMenu
        ? $promoMenu->sellingProducts()->where('isActive', true)->get()
        : collect();

        // Alternative approach if you want to be more flexible and find by name
        // $promoMenu = Menus::where('name', 'like', '%promo%')->first();
        // $promoProducts = $promoMenu ? 
        //     SellingProduct::where('menus_id', $promoMenu->id)
        //         ->where('isActive', true)
        //         ->get() : collect();

        // Use session-based cart for kiosk (no user authentication)
        $cart = Session::get('kiosk_cart', []);
        $cartCount = collect($cart)->sum('quantity');

        return Inertia::render('kiosk/Index', [
            'menus' => $menus,
            'promoProducts' => $promoProducts,
            'cartCount' => $cartCount,
        ]);
    }

    /**
     * Add product to kiosk cart (session-based)
     */
    public function addToCart(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:selling_products,id',
            'quantity'   => 'required|integer|min:1',
        ]);

        $cart = Session::get('kiosk_cart', []);
        
        // Check if product already exists in cart
        if (isset($cart[$request->product_id])) {
            $cart[$request->product_id]['quantity'] += $request->quantity;
        } else {
            // Get product details
            $product = SellingProduct::find($request->product_id);
            
            $cart[$request->product_id] = [
                'product_id' => $request->product_id,
                'quantity' => $request->quantity,
                'product_name' => $product->name,
                'price' => $product->price,
            ];
        }

        Session::put('kiosk_cart', $cart);

        return back()->with('success', "{$request->quantity} item(s) added to cart!");
    }
    

    /**
     * View kiosk cart items
     */
    public function viewCart()
{
    $cart = Session::get('kiosk_cart', []);

    // Clean inactive or deleted products
    foreach ($cart as $id => $item) {
        $product = SellingProduct::with('menu')->find($item['product_id']);

        if (
            !$product ||
            !$product->isActive ||
            !$product->menu ||
            !$product->menu->isActive
        ) {
            unset($cart[$id]); // Remove from session cart
        }
    }

    // Save cleaned cart
    Session::put('kiosk_cart', $cart);

    // Prepare data for frontend
    $cartItems = collect($cart)->map(function ($item) {
        $product = SellingProduct::find($item['product_id']);
        return (object) [
            'id'         => $item['product_id'],
            'product_id' => $item['product_id'],
            'quantity'   => $item['quantity'],
            'product'    => $product,
        ];
    });

    return Inertia::render('kiosk/Cart', [
        'cartItems' => $cartItems->values(),
    ]);
}

    /**
     * Update kiosk cart quantity
     */
    public function updateCart(Request $request, $productId)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = Session::get('kiosk_cart', []);

        if (isset($cart[$productId])) {
            $cart[$productId]['quantity'] = $request->quantity;
            Session::put('kiosk_cart', $cart);
        }

        return back()->with('success', 'Cart updated!');
    }

    /**
     * Remove product from kiosk cart
     */
    public function removeFromCart($productId)
    {
        $cart = Session::get('kiosk_cart', []);

        if (isset($cart[$productId])) {
            unset($cart[$productId]);
            Session::put('kiosk_cart', $cart);
        }

        return back()->with('success', "Item removed from cart!");
    }

    /**
     * Checkout: create order without user authentication
     */
    public function checkout()
    {
        $cart = Session::get('kiosk_cart', []);

        if (empty($cart)) {
            return back()->with('error', 'Your cart is empty!');
        }

        $transactionCode = null;

        DB::transaction(function () use ($cart, &$transactionCode) {
            $total = collect($cart)->sum(fn($item) => $item['price'] * $item['quantity']);

            $transactionCode = 'KIOSK-' . Str::upper(Str::random(8));

            $orderId = DB::table('orders')->insertGetId([
                'user_id' => null, // No user for kiosk orders
                'transaction_code' => $transactionCode,
                'total_amount' => $total,
                'status' => 'pending',
                'order_type' => 'kiosk', // To distinguish kiosk orders
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($cart as $item) {
                DB::table('order_items')->insert([
                    'order_id'   => $orderId,
                    'product_id' => $item['product_id'],
                    'quantity'   => $item['quantity'],
                    'price'      => $item['price'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Clear the kiosk cart
            Session::forget('kiosk_cart');
        });

        // return redirect()->route('kiosk.index')->with('success', 'Order placed successfully!');

        // dalhin sa success page yung transaction code
        return redirect()->route('kiosk.success', ['code' => $transactionCode])
                 ->with('success', 'Order placed successfully!');
    }

    /**
     * Success page after checkout
     */
    public function success($code)
{
    // Fetch order by transaction code
    $order = DB::table('orders')->where('transaction_code', $code)->first();

    if (!$order) {
        return redirect()->route('kiosk.index')->with('error', 'Order not found.');
    }

    // Get the products in the order
    $products = DB::table('order_items')
        ->join('selling_products', 'order_items.product_id', '=', 'selling_products.id')
        ->where('order_items.order_id', $order->id)
        ->select(
            'selling_products.name as name',
            'order_items.quantity as quantity',
            'order_items.price as price'
        )
        ->get();

    return Inertia::render('kiosk/Success', [
        'transactionCode' => $code,
        'products' => $products,
        'total' => $order->total_amount,
    ]);
}

    /**
     * Clear the kiosk cart
     */
    public function clearCart()
    {
        Session::forget('kiosk_cart');
        return back()->with('success', 'Cart cleared!');
    }
}