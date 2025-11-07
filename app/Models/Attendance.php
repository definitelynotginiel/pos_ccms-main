<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Attendance extends Model
{
    protected $fillable = [
        'email',
        'time_in',
        'time_out',
        'attendance_date',
        'status'
    ];

    protected $casts = [
        'time_in' => 'datetime',
        'time_out' => 'datetime',
        'attendance_date' => 'date',
    ];

    public static function getTodayAttendance($email)
    {
        return static::where('email', $email)
            ->where('attendance_date', today())
            ->first();
    }

    public function hasTimeOut()
    {
        return !is_null($this->time_out);
    }

    public function canTimeOut()
    {
        return !is_null($this->time_in) && is_null($this->time_out);
    }

    public function userAttendance(){
        return $this->belongsTo(User::class, 'email', 'email');
    }
}