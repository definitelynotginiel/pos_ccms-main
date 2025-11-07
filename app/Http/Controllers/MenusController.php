<?php

namespace App\Http\Controllers;

use App\Models\Menus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Illuminate\Support\Str;

class MenusController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $menus = Menus::with('menusbyUser')
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('transaction_code', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $menus->getCollection()->transform(function ($menu) {
            $menu->encrypted_id = Crypt::encryptString($menu->id);
            return $menu;
        });

        $totalMenus = Menus::count();
        $Inactive = Menus::where('isActive', false)->count();
        $Active = Menus::where('isActive', true)->count();

        return Inertia::render('menus/Index', [
            'menus' => $menus,
            'totalMenus' => $totalMenus,
            'Inactive' => $Inactive,
            'Active' => $Active,
            'filters' => $request->only('search'), // para dala sa frontend yung current search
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
        $request->validate([
            'name' => 'required|string|min:1|max:255',
            'description' => 'required|string|min:5|max:1000',
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240'
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('categories', $filename, 'public'); // storage/app/public/sellingproducts
            $validated['image_path'] = $path;
        }

        $categories = Menus::create([
            'transaction_code' => uniqid(),
            'name' => $request->name,
            'description' => $request->description,
            'user_id' => Auth::id(),
            'image_path' => $validated['image_path'] ?? null,
            'isActive' => true
        ]);
        return redirect()->route('menus.index')->with('success', 'Category inserted successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Menus $menus)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Menus $menus)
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
        'description' => 'required|string|min:5|max:1000',
        'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10240'
    ]);

    $menus = Menus::findOrFail($id);
    
    // Prepare data for update
    $dataToUpdate = [
        'name' => $request->name,
        'description' => $request->description,
    ];
    
    // Handle image upload separately
    if ($request->hasFile('image')) {
        // Delete old image if exists
        if ($menus->image_path && \Storage::disk('public')->exists($menus->image_path)) {
            \Storage::disk('public')->delete($menus->image_path);
        }
        
        $file = $request->file('image');
        $filename = (string) \Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('categories', $filename, 'public');
        $dataToUpdate['image_path'] = $path;
    }

    $menus->update($dataToUpdate);

    return redirect()->route('menus.index')->with('success', 'Category updated successfully');
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        Menus::findOrFail($id)->delete();
        return redirect()->route('menus.index')->with('success', 'Category deleted successfully!');
    }
    
    public function toggle($id)
    {
        $menus = Menus::findOrFail($id);
        $menus->isActive = !$menus->isActive; // invert value
        $menus->save();

        return back()->with('success', 'Category status updated!');
    }
}
