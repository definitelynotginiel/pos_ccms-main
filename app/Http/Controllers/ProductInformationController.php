<?php

namespace App\Http\Controllers;

use App\Models\ProductInformation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ProductInformationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $products = ProductInformation::with('user')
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

        $totalProduct = ProductInformation::count();

        return Inertia::render('products/Index', [
            'products' => $products,
            'totalProduct' => $totalProduct,
            'filters' => $request->only('search'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = ['Utensils','Plastic Bags','Box', 'Cups', 'Tissue', 'Others'];
        return Inertia::render('products/Create', [
            'categories' => $categories
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric',
            'qty' => 'required|integer',
            'critical_stock' => 'nullable|integer',
            'measurement' => 'required|string',
            'category' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240', // 10MB
        ]);

        // handle image
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('products', $filename, 'public'); // storage/app/public/products
            $validated['image_path'] = $path;
        }

        $product = ProductInformation::create([
            'transaction_code' => uniqid(),
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'price' => $validated['price'],
            'qty' => $validated['qty'],
            'critical_stacks' => $validated['critical_stock'] ?? 0,
            'measurement' => $validated['measurement'],
            'category' => $validated['category'] ?? null,
            'isActive' => $validated['is_active'] ?? false,
            'image_path' => $validated['image_path'] ?? null,
        ]);

        return redirect()->route('products.index')->with('success', 'Product added.');
    }

    /**
     * Display the specified resource.
     */
    public function show($encrypted_id)
    {
        $id = Crypt::decryptString($encrypted_id);
        $product = ProductInformation::with('user')->findOrFail($id);

        return Inertia::render('products/Show', [
            'product' => $product,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ProductInformation $productInformation)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'critical_stacks' => 'required|integer',
            'price' => 'required|numeric',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240'
        ]);

        $productInformation = ProductInformation::findOrFail($id);

        // Prepare data for update
        $dataToUpdate = [
            'name' => $request->name,
            'price' => $request->price,
            'critical_stacks' => $request->critical_stacks,
        ];
        // Handle image upload separately
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($productInformation->image_path && Storage::disk('public')->exists($productInformation->image_path)) {
                Storage::disk('public')->delete($productInformation->image_path);
            }
            
            $file = $request->file('image');
            $filename = (string) \Str::uuid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('products', $filename, 'public');
            $dataToUpdate['image_path'] = $path;
        }
        $productInformation->update($dataToUpdate);

        return redirect()->route('products.index')->with('success', 'Product updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $product = ProductInformation::findOrFail($id);
        // i-check kung may image at existing pa
        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->delete();
        return redirect()->route('products.index')->with('success', 'Product deleted successfully!');
    }
    public function toggle($id)
    {
        $product = ProductInformation::findOrFail($id);
        $product->isActive = !$product->isActive; // invert value
        $product->save();

        return back()->with('success', 'Product status updated!');
    }
}
