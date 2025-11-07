<?php

namespace App\Http\Controllers;

use App\Models\CcmsTarget;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;

class CcmsTargetController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

		$ccmstarget = CcmsTarget::with('user')
			->when($search, function ($query, $search) {
				$query->where('month', 'like', "%{$search}%")
					->orWhere('transaction_code', 'like', "%{$search}%");
			})
			->latest()
			->paginate(10)
			->withQueryString();

		$ccmstarget->getCollection()->transform(function ($target) {
			$target->encrypted_id = Crypt::encryptString($target->id);
			return $target;
		});

        //para to sa monthly target
        $currentMonth = Carbon::now()->format('Y-m'); 
        $targetAmount = CcmsTarget::where('month', $currentMonth)
            ->sum('target');

        //para to sa count kung ilang months na nakaregister sa databse.
        $count = CcmsTarget::count();

        // Monthly Sales
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth   = Carbon::now()->endOfMonth();
        $monthlysales = Order::where('status', 'paid')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');

		return Inertia::render('ccmstarget/Index', [
			'ccmstarget' => $ccmstarget,
            'count' => $count,
            'targetAmount' => $targetAmount,
            'monthlysales' => $monthlysales,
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
            'month' => ['required', 'min:5'],
            'target' => ['required', 'min:2']
        ]);

        CcmsTarget::create([
            'transaction_code' => uniqid(),
            'user_id' => Auth::id(),
            'target' => $request->target,
            'month' => $request->month
        ]);
        return redirect()->route('ccmstarget.index')->with('success', 'Monthly Revenue Target setup successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(CcmsTarget $ccmsTarget)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(CcmsTarget $ccmsTarget)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'month' => ['required', 'min:1'],
            'target' => ['required', 'min:2']
        ]);
        
        $ccms = CcmsTarget::findOrFail($id);
        if($ccms){
            $ccms->update([
                'month' => $request->month,
                'target' => $request->target,
                'actual_income' => $request->actual_income,
            ]);
        }else{
            return false;
        }   
        return redirect()->route('ccmstarget.index')->with('success', 'Target updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {   
        CcmsTarget::findOrFail($id)->delete();
        return redirect()->route('ccmstarget.index')->with('success', 'Target deleted successfully');
    }

    public function toggle($id)
    {
        $ccms = CcmsTarget::findOrFail($id);
        $ccms->isAchieved = !$ccms->isAchieved; // invert value
        $ccms->save();

        return back()->with('success', 'ccms status updated!');
    }
}
