<?php

namespace App\Http\Controllers;
use App\Models\CcmsRating;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;

use Illuminate\Http\Request;

class CcmsRatingsController extends Controller
{
    public function index(Request $request){
        $search = $request->input('search');

        // Get aggregated data per user using JOIN
        $query = CcmsRating::select(
                    'ccms_ratings.ccms_user_id',
                    DB::raw('CAST(AVG(ccms_ratings.rating) AS DECIMAL(10,2)) as average_rating'),
                    DB::raw('CAST(COUNT(*) AS UNSIGNED) as total_ratings')
                )
                ->join('ccms_users', 'ccms_ratings.ccms_user_id', '=', 'ccms_users.id')
                ->when($search, function ($q) use ($search) {
                    $q->where(function($query) use ($search) {
                        $query->where('ccms_users.name', 'like', "%{$search}%")
                              ->orWhere('ccms_users.transaction_code', 'like', "%{$search}%");
                    });
                })
                ->groupBy('ccms_ratings.ccms_user_id')
                ->orderByDesc('average_rating');

        $ccmsratings = $query->paginate(10)->withQueryString();

        // Load relationships, encrypt IDs, and explicitly cast numeric values
        $ccmsratings->getCollection()->transform(function ($rating) {
            $rating->ccmsUser = \App\Models\CcmsUser::find($rating->ccms_user_id);
            $rating->encrypted_id = Crypt::encryptString($rating->ccms_user_id);
            
            // Explicit type casting to ensure numbers are returned as floats/integers
            $rating->average_rating = (float) $rating->average_rating;
            $rating->total_ratings = (int) $rating->total_ratings;
            $rating->ccms_user_id = (int) $rating->ccms_user_id;
            
            return $rating;
        });

        return Inertia::render('ccmsevaluation/Index', [
            'ccmsratings' => $ccmsratings,
            'filters' => $request->only('search'),
        ]);
    }

    public function show($id)
    {
        // decrypt the id
        $ratingId = Crypt::decryptString($id);

        // kunin yung user id mula sa rating
        $rating = CcmsRating::with('ccmsUser')->findOrFail($ratingId);
        $userId = $rating->ccms_user_id;

        $user = $rating->ccmsUser;

        // today
        $dailyRating = CcmsRating::where('ccms_user_id', $userId)
            ->whereDate('created_at', Carbon::today())
            ->avg('rating');

        // this week
        $weeklyRating = CcmsRating::where('ccms_user_id', $userId)
            ->whereBetween('created_at', [
                Carbon::now()->startOfWeek(), 
                Carbon::now()->endOfWeek()
            ])
            ->avg('rating');

        // this month
        $monthlyRating = CcmsRating::where('ccms_user_id', $userId)
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->avg('rating');

        // all ratings for history
        $ratingsHistory = CcmsRating::where('ccms_user_id', $userId)
            ->latest()
            ->get();

        return Inertia::render('ccmsevaluation/Show', [
            'user' => $user,
            // Explicit type casting with null coalescing
            'dailyRating' => $dailyRating ? (float) round($dailyRating, 2) : 0.0,
            'weeklyRating' => $weeklyRating ? (float) round($weeklyRating, 2) : 0.0,
            'monthlyRating' => $monthlyRating ? (float) round($monthlyRating, 2) : 0.0,
            'ratingsHistory' => $ratingsHistory,
        ]);
    }
}