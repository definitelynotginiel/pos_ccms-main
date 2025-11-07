<!DOCTYPE html>
<html>
<head>
    <title>Attendance Verification</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px;">
    <div style="max-width: 600px; margin: 0 auto; background-color: white; padding: 30px; border-radius: 10px;">
        <h2 style="color: #333; text-align: center;">Attendance Verification</h2>
        
        <p>Hello,</p>
        
        <p>Your attendance verification code is:</p>
        
        <div style="text-align: center; margin: 30px 0;">
            <span style="font-size: 32px; font-weight: bold; color: #ff6b35; letter-spacing: 5px; padding: 15px 30px; border: 2px dashed #ff6b35; border-radius: 10px; display: inline-block;">
                {{ $otpCode }}
            </span>
        </div>
        
        <p>This code will expire in 10 minutes.</p>
        
        <p>If you didn't request this code, please ignore this email.</p>
        
        <hr style="margin: 30px 0; border: none; border-top: 1px solid #eee;">
        
        <p style="color: #666; font-size: 12px; text-align: center;">
            This is an automated message, please do not reply.
        </p>
    </div>
</body>
</html>