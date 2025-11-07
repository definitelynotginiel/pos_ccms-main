<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\ProductInformation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;


class InventoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $products = Inventory::with('userinventorylog')
        ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('transaction_code', 'like', "%{$search}%");
            })
        ->latest()
        ->paginate(10)
        ->withQueryString();

        // lagyan ng encrypted_id
        $products->getCollection()->transform(function ($product) {
            $product->encrypted_id = Crypt::encryptString($product->id);
            return $product;
        });

        $countToday = Inventory::whereDate('created_at', today())->count();

        return Inertia::render('inventory/Index', [
            'productlist' => $products,
            'countToday'  => $countToday,
            'filters' => $request->only('search'),
            'flash' => [
                            'error' => session('error'),
                            'success' => session('success'),
                        ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id'  => ['required', 'exists:product_information,id'],
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        // Find product first
        $product = ProductInformation::findOrFail($validated['id']);

        if ($product->qty < $validated['qty']) {
            return redirect()->route('inventory.show', $product->transaction_code)->with('error', 'Not enough stock available.');
        }

        DB::transaction(function () use ($validated) {
            $product = ProductInformation::findOrFail($validated['id']);

            // bawas sa current stack
            $product->update([
                'qty' => $product->qty - $validated['qty'],
            ]);

            // log inventory movement
            Inventory::create([
                'transaction_code'        => Str::uuid()->toString(), // mas safe kaysa uniqid()
                'name'                    => $product->name,
                'qty'                     => $validated['qty'],
                'product_information_id'  => $product->id,
                'user_id'                 => Auth::id(),
            ]);
        });

        return redirect()->route('inventory.index')->with('success', 'Inventory stored successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show($transactionCode)
    {
        $product = ProductInformation::with('user')
            ->where('transaction_code', $transactionCode)
            ->first();

        if (!$product) {
            return redirect()->route('inventory.index')
                ->with('error', 'Product code not found in the database.');
        }

        return Inertia::render('inventory/Show', [
            'product' => $product,
            'flash' => [
                'error' => session('error'),
                'success' => session('success'),
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Inventory $inventory)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
{
    $validated = $request->validate([
        'qty' => ['required', 'integer', 'min:1'],
    ]);

    $inventory = Inventory::findOrFail($id);
    $product = ProductInformation::findOrFail($inventory->product_information_id);
    $qtyDifference = $validated['qty'] - $inventory->qty;

    // Validation check with proper error response
    if ($qtyDifference > 0 && $product->qty < $qtyDifference) {
        // Use validation error instead of flash message
        return redirect()->route('inventory.index')->withErrors([
            'qty' => "Insufficient stock available. Current stock: {$product->qty}"
        ]);
    }

    DB::transaction(function () use ($validated, $inventory, $product, $qtyDifference) {
        if ($qtyDifference > 0) {
            $product->update(['qty' => $product->qty - $qtyDifference]);
        } elseif ($qtyDifference < 0) {
            $product->update(['qty' => $product->qty + abs($qtyDifference)]);
        }

        $inventory->update(['qty' => $validated['qty']]);
    });

    return redirect()->route('inventory.index')->with('success', 'Inventory Updated!');
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Inventory $inventory)
    {
        //
    }
}
