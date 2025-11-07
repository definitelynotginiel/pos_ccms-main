<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Menus;
use App\Models\PoS;
use App\Models\SellingProduct;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Session;

class PoSController extends Controller
{
    /**
     * Display menus with active products
     */
    public function index()
    {
        $menus = Menus::with(['sellingProducts' => function($query) {
            $query->where('isActive', true);
        }])
        ->where('isActive', true)
        ->get();

        $cartCount = Cart::where('user_id', Auth::id())->sum('quantity');

        return Inertia::render('pos/Index', [
            'menus' => $menus,
            'cartCount' => $cartCount,
        ]);
    }

    /**
     * Add product to cart
     */
    public function addToCart(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:selling_products,id',
            'quantity'   => 'required|integer|min:1',
        ]);

        $cartItem = Cart::where('user_id', Auth::id())
            ->where('product_id', $request->product_id)
            ->first();

        if ($cartItem) {
            // Update existing quantity
            $cartItem->increment('quantity', $request->quantity);
        } else {
            // Create new cart row
            Cart::create([
                'user_id'    => Auth::id(),
                'product_id' => $request->product_id,
                'quantity'   => $request->quantity,
            ]);
        }

        return back()->with('success', "{$request->quantity} item(s) added to cart!");
    }

    /**
     * View cart items
     */
    public function viewCart()
{
    $cartItems = Cart::with(['product.menu'])
        ->where('user_id', Auth::id())
        ->get();

    // ✅ Remove any inactive or missing products/menus
    foreach ($cartItems as $item) {
        if (
            !$item->product ||
            !$item->product->isActive ||
            !$item->product->menu ||
            !$item->product->menu->isActive
        ) {
            $item->delete();
        }
    }

    // Reload cart after cleanup
    $cartItems = Cart::with('product')
        ->where('user_id', Auth::id())
        ->get();

    return Inertia::render('pos/Cart', [
        'cartItems' => $cartItems,
    ]);
}

    /**
     * Update cart quantity
     */
    public function updateCart(Request $request, Cart $cart)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        if ($cart->user_id !== Auth::id()) {
            abort(403);
        }

        $cart->update([
            'quantity' => $request->quantity,
        ]);

        return back()->with('success', 'Cart updated!');
    }

    /**
     * Remove product from cart
     */
    public function removeFromCart(Cart $cart)
    {
        if ($cart->user_id !== Auth::id()) {
            abort(403);
        }

        $cart->delete();

        return back()->with('success', "{$cart->product->name} removed from cart!");
    }

    /**
     * Checkout: move cart to orders (po_s)
     */
    public function checkout()
    {
        $userId = Auth::id();

        $cartItems = Cart::with('product')
            ->where('user_id', $userId)
            ->get();

        if ($cartItems->isEmpty()) {
            return back()->with('error', 'Your cart is empty!');
        }

        DB::transaction(function () use ($cartItems, $userId, &$transactionCode) {
            $total = $cartItems->sum(fn($item) => $item->product->price * $item->quantity);

            $transactionCode = 'ORD-' . Str::upper(Str::random(8));

            $orderId = DB::table('orders')->insertGetId([
                'user_id' => $userId,
                'transaction_code' => $transactionCode,
                'total_amount' => $total,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($cartItems as $item) {
                DB::table('order_items')->insert([
                    'order_id'   => $orderId,
                    'product_id' => $item->product_id,
                    'quantity'   => $item->quantity,
                    'price'      => $item->product->price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            Cart::where('user_id', $userId)->delete();
        });

        return redirect()->route('pos.success', ['code' => $transactionCode])
                 ->with('success', 'Order placed successfully!');
    }
    public function success($code)
{
    // Fetch order by transaction code
    $order = DB::table('orders')->where('transaction_code', $code)->first();

    if (!$order) {
        return redirect()->route('pos.index')->with('error', 'Order not found.');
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

    return Inertia::render('pos/Success', [
        'transactionCode' => $code,
        'products' => $products,
        'total' => $order->total_amount,
    ]);
}
public function clearCart()
{
    $user = auth()->user();

    // Delete all items in the user's cart (assuming Cart model exists)
    \App\Models\Cart::where('user_id', $user->id)->delete();

    return back()->with('success', 'Cart cleared!');
}

}
