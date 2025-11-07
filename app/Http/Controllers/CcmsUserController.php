<?php

namespace App\Http\Controllers;

use App\Models\CcmsRating;
use App\Models\CcmsUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Endroid\QrCode\Builder\Builder;
use Illuminate\Support\Facades\Storage;


class CcmsUserController extends Controller
{
	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		$search = $request->input('search');

		$ccmsUser = CcmsUser::with('ccmsUser')
			->when($search, function ($query, $search) {
				$query->where('name', 'like', "%{$search}%")
					->orWhere('transaction_code', 'like', "%{$search}%");
			})
			->latest()
			->paginate(10)
			->withQueryString();

		$ccmsUser->getCollection()->transform(function ($product) {
			$product->encrypted_id = Crypt::encryptString($product->id);
			return $product;
		});

		$totalccmsUser = CcmsUser::count();

		return Inertia::render('ccms/Index', [
			'ccmsUser' => $ccmsUser,
			'totalccmsUser' => $totalccmsUser,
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
		$data = $request->validate([
			'name' => 'required|string|max:255',
			'image' => 'nullable|image|max:2048',
		]);

		// save image if present
		if ($request->hasFile('image')) {
			$data['image_path'] = $request->file('image')->store('ccms/images', 'public');
		}

		// generate transaction code (unique)
		$transactionCode = 'CCMS-' . strtoupper(Str::random(8));

		$ccmsUser = CcmsUser::create([
			'transaction_code' => $transactionCode,
			'name' => $data['name'],
			'image_path' => $data['image_path'] ?? null,
			'user_id' => Auth::id(),
			'isActive' => true
		]);

		/**
		 * Example URL: https://domain.com/ccms/rate/CCMS-ABCDEFGH
		 */
		$url = route('ccmsuser.rate', ['transaction' => $ccmsUser->transaction_code]);

		$qr = Builder::create()
			->data($url)
			->size(200)
			->margin(10)
			->build();

		$qrPath = "ccms/qrcodes/{$ccmsUser->id}.png";
		file_put_contents(storage_path("app/public/{$qrPath}"), $qr->getString());

		$ccmsUser->update(['qr_code_path' => $qrPath]);

		return redirect()->route('ccmsuser.index')->with('success', 'User created with QR code');
	}

	/**
	 * Display the specified resource.
	 */
	public function show($encrypted_id)
	{
		$id = Crypt::decryptString($encrypted_id);
        $ccmsUser = CcmsUser::with('ccmsUser')->findOrFail($id);

        return Inertia::render('ccms/Show', [
            'ccmsUser' => $ccmsUser,
        ]);
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit(CcmsUser $ccmsUser)
	{
		//
	}

	/**
	 * Update the specified resource in storage.
	 */
	public function update(Request $request, CcmsUser $ccmsUser)
	{
		//
	}

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy($id)
	{
		$ccmsUser = CcmsUser::findOrFail($id);

		if ($ccmsUser->image_path && Storage::disk('public')->exists($ccmsUser->image_path)) {
			Storage::disk('public')->delete($ccmsUser->image_path);
		}

		if ($ccmsUser->qr_code_path && Storage::disk('public')->exists($ccmsUser->qr_code_path)) {
			Storage::disk('public')->delete($ccmsUser->qr_code_path);
		}

		$ccmsUser->delete();

		return redirect()->route('ccmsuser.index')->with('success', 'User Information deleted successfully!');
	}

	public function toggle($id)
    {
        $product = CcmsUser::findOrFail($id);
        $product->isActive = !$product->isActive; // invert value
        $product->save();

        return back()->with('success', 'User status updated!');
    }

	public function showRatingForm($transaction)
	{
		$ccmsUser = CcmsUser::where('transaction_code', $transaction)->firstOrFail();
		return inertia('ccms/Rate', [
			'ccmsUser' => $ccmsUser,
		]);
	}

	public function submitRating(Request $request, $transaction)
	{
		$ccmsUser = CcmsUser::where('transaction_code', $transaction)->firstOrFail();

		$data = $request->validate([
			'name' => 'required|string|min:4',
			'rating' => 'required|integer|min:1|max:5',
			'comment' => 'nullable|string|max:1000',
		]);

		// Example: save to ratings table (you’ll need a model/migration for this)
		CcmsRating::create([
			'ccms_user_id' => $ccmsUser->id,
			'name' => $data['name'],
			'rating' => $data['rating'],
			'comment' => $data['comment'],
		]);

		return redirect()->route('ccmsuser.thankyou', $transaction);
	}
	public function thankYou($transaction)
	{
		$ccmsUser = CcmsUser::where('transaction_code', $transaction)->firstOrFail();
		
		return inertia('ccms/ThankYou', [
			'ccmsUser' => $ccmsUser
		]);
	}

}
