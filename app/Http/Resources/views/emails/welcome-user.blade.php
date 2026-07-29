<!-- resources/views/emails/welcome-user.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
        .wrapper { max-width: 560px; margin: 40px auto; background: #ffffff; border-radius: 8px; overflow: hidden; }
        .header { background: #1B6B3A; padding: 32px 40px; text-align: center; }
        .header h1 { color: #ffffff; margin: 0; font-size: 22px; }
        .body { padding: 36px 40px; color: #374151; }
        .body p { line-height: 1.7; margin: 0 0 16px; }
        .password-box { background: #F0FBF4; border: 2px solid #1B6B3A; border-radius: 8px;
            padding: 20px; text-align: center; margin: 24px 0; }
        .password-box p { margin: 0 0 6px; font-size: 13px; color: #6B7280; }
        .password-box .pwd { font-size: 26px; font-weight: bold; color: #1B6B3A;
            letter-spacing: 2px; font-family: monospace; }
        .btn { display: inline-block; background: #1B6B3A; color: #ffffff !important;
            padding: 14px 32px; border-radius: 6px; text-decoration: none;
            font-weight: bold; font-size: 15px; margin: 8px 0; }
        .warning { background: #FEF3DC; border-left: 4px solid #E8A020; padding: 14px 16px;
            border-radius: 4px; font-size: 13px; color: #92400E; margin-top: 24px; }
        .footer { padding: 20px 40px; text-align: center; font-size: 12px; color: #9CA3AF;
            border-top: 1px solid #F3F4F6; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="header">
            <h1>{{ $schoolName }}</h1>
        </div>
        <div class="body">
            <p>Hi <strong>{{ $userName }}</strong>,</p>

            <p>Your account has been created on <strong>{{ $schoolName }}'s</strong> school
            management portal. Your role is <strong>{{ ucfirst($role) }}</strong>.</p>

            <p>Here are your temporary login details:</p>

            <div class="password-box">
                <p>Email</p>
                <div class="pwd" style="font-size:16px;">{{ $userEmail }}</div>
                <p style="margin-top:16px;">Temporary Password</p>
                <div class="pwd">{{ $tempPassword }}</div>
            </div>

            <p style="text-align:center;">
                <a href="{{ $loginUrl }}" class="btn">Log In Now</a>
            </p>

            <div class="warning">
                ⚠️ <strong>Important:</strong> You will be asked to change this password
                immediately after your first login. Please do not share it with anyone.
            </div>

            <p style="margin-top:24px;">If you have any trouble logging in, contact your
            school administrator or reply to this email.</p>
        </div>
        <div class="footer">
            This email was sent by {{ $schoolName }} via Doma School Management Platform.
        </div>
    </div>
</body>
</html>