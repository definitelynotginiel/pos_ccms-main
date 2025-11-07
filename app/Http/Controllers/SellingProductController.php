<?php

namespace App\Http\Controllers;

use App\Models\SellingProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Menus;

class SellingProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $products = SellingProduct::with('user')
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('transaction_code', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString(); // para hindi mawala yung search term kapag nag-paginate

        // lagyan ng encrypted_id
        $products->getCollection()->transform(function ($product) {
            $product->encrypted_id = Crypt::encryptString($product->id);
            return $product;
        });

        $totalProduct = SellingProduct::count();
        $totalInactive = SellingProduct::where('isActive', false)->count();
        $totalActive = SellingProduct::where('isActive', true)->count();

        return Inertia::render('sellingproduct/Index', [
            'products' => $products,
            'totalProduct' => $totalProduct,
            'inActive' => $totalInactive ,
            'Active' => $totalActive ,
            'filters' => $request->only('search'), // para dala sa frontend yung current search
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = Menus::select('id', 'name')->get(); 
        $sizes = ['Regular', 'Medium', 'Large', 'Extra Large'];

        return Inertia::render('sellingproduct/Create', [
            'categories' => $categories,
            'sizes' => $sizes,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
        {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string|min:5',
            'price' => 'required|numeric',
            'sizes' => 'nullable|string',
            'category_id' => ['required', 'exists:menuses,id'],
            'is_active' => 'nullable|boolean',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240', // 10MB
        ]);

        // handle image
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('sellingproducts', $filename, 'public'); // storage/app/public/sellingproducts
            $validated['image_path'] = $path;
        }

        $product = SellingProduct::create([
            'transaction_code' => uniqid(),
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'sizes' => $validated['sizes'] ?? null,
            'menus_id' => $validated['category_id'] ?? null,
            'isActive' => $validated['is_active'] ?? false,
            'image_path' => $validated['image_path'] ?? null,
        ]);

        return redirect()->route('sellingproduct.index')->with('success', 'Product added.');
    }

    /**
     * Display the specified resource.
     */
    public function show($encrypted_id)
    {        
        $id = Crypt::decryptString($encrypted_id);
        $product = SellingProduct::with(['user', 'menu'])->findOrFail($id);

        return Inertia::render('sellingproduct/Show', [
            'product' => $product,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SellingProduct $sellingProduct)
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
            'description' => 'required|string|min:5',
            'price' => 'required|numeric',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240'
        ]);

        $SellingProduct = SellingProduct::findOrFail($id);

        // Prepare data for update
    $dataToUpdate = [
        'name' => $request->name,
        'description' => $request->description,
        'price' => $request->price,
    ];

    // Handle image upload separately
    if ($request->hasFile('image')) {
        // Delete old image if exists
        if ($SellingProduct->image_path && Storage::disk('public')->exists($SellingProduct->image_path)) {
            Storage::disk('public')->delete($SellingProduct->image_path);
        }
        
        $file = $request->file('image');
        $filename = (string) \Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('sellingproducts', $filename, 'public');
        $dataToUpdate['image_path'] = $path;
    }

    $SellingProduct->update($dataToUpdate);

    return redirect()->route('sellingproduct.index')->with('success', 'Product updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $product = SellingProduct::findOrFail($id);

        // i-check kung may image at existing pa
        if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->delete();
        return redirect()->route('sellingproduct.index')->with('success', 'Product deleted successfully!');
    }

    public function toggle($id)
    {
        $product = SellingProduct::findOrFail($id);
        $product->isActive = !$product->isActive; // invert value
        $product->save();

        return back()->with('success', 'Product status updated!');
    }
}
