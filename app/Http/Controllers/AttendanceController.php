<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Mail;
use App\Models\AttendanceOtp;
use App\Mail\AttendanceOtpMail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class AttendanceController extends Controller
{
    public function index()
    {
        return Inertia::render('attendance/Index');
    }

    public function show(Request $request)
    {
    $search = $request->input('search');

    $attendance = Attendance::select([
            'attendances.*',
            'users.name as user_name',
            'users.role_id',
            'roles.id as role_id',
            'roles.name as role_name'
        ])
        ->join('users', 'attendances.email', '=', 'users.email')
        ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
        ->when($search, function ($query, $search) {
            $query->where(function ($query) use ($search) {
                $query->where('attendances.email', 'like', "%{$search}%")
                  ->orWhere('users.name', 'like', "%{$search}%")
                  ->orWhere('roles.name', 'like', "%{$search}%");
            });
        })
        ->latest('attendances.created_at')
        ->paginate(10)
        ->withQueryString();

    // Transform the data to include role as nested object
    $attendance->getCollection()->transform(function ($item) {
        $item->role = [
            'id' => $item->role_id,
            'name' => $item->role_name
        ];
        unset($item->role_id, $item->role_name);
        return $item;
    });

    $countToday = Attendance::whereDate('created_at', today())->count();

    return Inertia::render('attendance/ShowAttendance', [
        'filters' => $request->only('search'),
        'attendance' => $attendance,
        'countToday' => $countToday,
    ]);
    }

    
    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        // Check if user exists in database
        $user = User::where('email', $request->email)->first();
        
        if (!$user) {
            return back()->withErrors(['email' => 'Email not found in our system.']);
        }

        // Generate OTP
        $otpRecord = AttendanceOtp::generateOtp($request->email);

        // Send email
        Mail::to($request->email)->send(new AttendanceOtpMail($otpRecord->otp_code, $request->email));

        return back()->with('success', 'Verification code sent to your email!');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp_code' => 'required|string|size:6'
        ]);

        // Verify OTP
        $otpRecord = AttendanceOtp::where('email', $request->email)
            ->where('otp_code', $request->otp_code)
            ->where('is_verified', false)
            ->first();

        if (!$otpRecord) {
            return back()->withErrors(['otp_code' => 'Invalid verification code.']);
        }

        if ($otpRecord->isExpired()) {
            return back()->withErrors(['otp_code' => 'Verification code has expired.']);
        }

        // Check if user exists
        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return back()->withErrors(['email' => 'Email not found in our system.']);
        }

        // Check today's attendance
        $todayAttendance = Attendance::getTodayAttendance($request->email);

        if (!$todayAttendance) {
            // First time today - TIME IN
            $attendance = Attendance::create([
                'email' => $request->email,
                'time_in' => now(),
                'attendance_date' => today(),
                'status' => 'present'
            ]);
            
            $message = 'Time In recorded successfully at ' . $attendance->time_in->format('h:i A');
            
        } elseif ($todayAttendance->canTimeOut()) {
            // Already has time in, now TIME OUT
            $todayAttendance->update([
                'time_out' => now(),
                'status' => 'present'
            ]);
            
            $message = 'Time Out recorded successfully at ' . $todayAttendance->time_out->format('h:i A');
            
        } else {
            // Already completed (has both time in and time out)
            return back()->withErrors(['email' => 'You have already completed your attendance for today.']);
        }

        // Mark OTP as verified
        $otpRecord->update(['is_verified' => true]);

        return back()->with('success', $message);
    }

    // Optional: Method to show attendance history
    public function history(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $attendances = Attendance::where('email', $request->email)
            ->orderBy('attendance_date', 'desc')
            ->paginate(10);

        return response()->json($attendances);
    }
}