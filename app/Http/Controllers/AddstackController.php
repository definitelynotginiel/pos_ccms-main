<?php

namespace App\Http\Controllers;

use App\Models\Addstack;
use App\Models\ProductInformation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class AddstackController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $products = Addstack::with('useraddstacklogs')
        ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('transaction_code', 'like', "%{$search}%");
            })
        ->latest()
        ->paginate(10)
        ->withQueryString();

        $products->getCollection()->transform(function ($product){
            $product->encrypted_id = Crypt::encryptString($product->id);
            return $product;
        });

        $countToday = Addstack::whereDate('created_at', today())->count();

        return Inertia::render('addstack/Index', [
            'productlist' => $products,
            'countToday' => $countToday,
            'filters' => $request->only('search'),
            'flash' => [
                'error' => session('error'),
                'success' => session('success'),
            ]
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
        DB::transaction(function () use ($validated) {
            $product = ProductInformation::findOrFail($validated['id']);

            // Add sa current stack
            $product->update([
                'qty' => $product->qty + $validated['qty'],
            ]);

            // log add stack movement
            Addstack::create([
                'transaction_code'        => Str::uuid()->toString(), // mas safe kaysa uniqid()
                'name'                    => $product->name,
                'qty'                     => $validated['qty'],
                'product_information_id'  => $product->id,
                'user_id'                 => Auth::id(),
            ]);
        });
        return redirect()->route('addstack.index')->with('success', 'Inventory stored successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show($transactionCode)
    {
        $product = ProductInformation::with('user')
            ->where('transaction_code', $transactionCode)
            ->first();

        if(!$product){
            return redirect()->route('addstack.index')->with('error', 'Product code not found in the database');
        }

        return Inertia::render('addstack/Show', [
            'product' => $product
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Addstack $addstack)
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

        DB::transaction(function () use ($validated , $id){
            $addstack = Addstack::findOrFail($id);
            $product   = ProductInformation::findOrFail($addstack->product_information_id);

            if($addstack->qty >= $validated['qty']){
                $result = $addstack->qty - $validated['qty'];

                $ifSuccess = $addstack->update([
                    'qty' => $validated['qty']
                ]);

                if($ifSuccess){
                    $product->update([
                        'qty' => $product->qty - $result
                    ]);
                }else{
                    return false;
                }
            }else{
                $result = $validated['qty'] - $addstack->qty ;
                $ifSuccessupdated = $addstack->update([
                    'qty' => $validated['qty']
                ]);
                if($ifSuccessupdated){
                    $product->update([
                        'qty' => $product->qty + $result
                    ]);
                }else{
                    return false;
                }
            }
        });
        return redirect()->route('addstack.index')->with('success', 'Add Stock Module Updated!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Addstack $addstack)
    {
        //
    }
}
