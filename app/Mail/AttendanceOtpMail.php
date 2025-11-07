<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AttendanceOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public $otpCode;
    public $email;

    public function __construct($otpCode, $email)
    {
        $this->otpCode = $otpCode;
        $this->email = $email;
    }

    public function build()
    {
        return $this->subject('Attendance Verification Code')
                    ->view('emails.attendance-otp');
    }
}