<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Your Password</title>
</head>
<body style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; line-height: 1.6; color: #27272a; background-color: #fafafa; margin: 0; padding: 32px 16px;">
    <div style="max-width: 560px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; overflow: hidden;">
        <div style="padding: 20px 24px; border-bottom: 1px solid #e4e4e7; background-color: #fafafa;">
            <h1 style="margin: 0; font-size: 18px; font-weight: 600; color: #18181b;">Reset Your Password</h1>
        </div>

        <div style="padding: 24px; font-size: 14px;">
            <p style="margin-top: 0;">Hello {{ $user->name }},</p>

            <p>You are receiving this email because we received a password reset request for your account.</p>

            <div style="text-align: center; margin: 28px 0;">
                <a href="{{ $resetUrl }}"
                   style="display: inline-block; padding: 10px 20px; background-color: #4f46e5; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 14px;">
                    Reset Password
                </a>
            </div>

            <p>This password reset link will expire in 60 minutes.</p>

            <p style="margin-bottom: 0;">If you did not request a password reset, no further action is required.</p>

            <hr style="border: none; border-top: 1px solid #e4e4e7; margin: 24px 0;">

            <p style="font-size: 12px; color: #71717a; margin-bottom: 0;">
                If you're having trouble clicking the "Reset Password" button, copy and paste the URL below into your web browser:
                <br>
                <a href="{{ $resetUrl }}" style="color: #4f46e5; word-break: break-all;">{{ $resetUrl }}</a>
            </p>
        </div>
    </div>
</body>
</html>
