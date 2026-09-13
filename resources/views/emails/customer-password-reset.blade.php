<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reset Your Password</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f8fafc; color: #1e293b; padding: 40px 20px; margin: 0;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
        <h1 style="font-size: 20px; font-weight: 700; margin-top: 0; margin-bottom: 16px; color: #0f172a;">Password Reset Request</h1>
        <p style="font-size: 15px; line-height: 1.6; margin-bottom: 16px;">Hello {{ $user->name }},</p>
        <p style="font-size: 15px; line-height: 1.6; margin-bottom: 24px;">
            You are receiving this email because we received a password reset request for your customer account at <strong>{{ $tenant->name }}</strong>.
        </p>
        <div style="text-align: center; margin: 32px 0;">
            <a href="{{ $resetUrl }}" style="background-color: #0f172a; color: #ffffff; padding: 12px 24px; border-radius: 8px; font-size: 15px; font-weight: 600; text-decoration: none; display: inline-block;">
                Reset Password
            </a>
        </div>
        <p style="font-size: 13px; color: #64748b; line-height: 1.5; margin-bottom: 16px;">
            This password reset link will expire in 60 minutes. If you did not request a password reset, no further action is required.
        </p>
        <hr style="border: none; border-top: 1px solid #f1f5f9; margin: 24px 0;">
        <p style="font-size: 12px; color: #94a3b8; line-height: 1.5; margin-bottom: 0;">
            If you're having trouble clicking the "Reset Password" button, copy and paste the URL below into your web browser:<br>
            <span style="color: #64748b; word-break: break-all;">{{ $resetUrl }}</span>
        </p>
    </div>
</body>
</html>
