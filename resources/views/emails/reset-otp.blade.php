<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $appName }} – Password Reset OTP</title>
</head>
<body style="margin:0;padding:0;background-color:#f5f5f4;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#292524;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f5f5f4;padding:32px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e7e5e4;box-shadow:0 4px 16px rgba(0,0,0,0.04);">
                {{-- Header --}}
                <tr>
                    <td style="background:linear-gradient(135deg,#1f6f43 0%,#12432a 100%);padding:28px 32px;text-align:center;">
                        <div style="display:inline-block;background-color:rgba(255,255,255,0.15);color:#ffffff;font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;padding:5px 12px;border-radius:999px;margin-bottom:10px;">
                            Security Verification
                        </div>
                        <h1 style="margin:0;font-size:24px;font-weight:700;color:#ffffff;letter-spacing:-0.3px;">
                            {{ $appName }}
                        </h1>
                    </td>
                </tr>

                {{-- Body --}}
                <tr>
                    <td style="padding:32px;">
                        <p style="margin:0 0 12px;font-size:16px;font-weight:600;color:#1c1917;">
                            Hello {{ $name }},
                        </p>
                        <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#57534e;">
                            We received a request to reset the password for your staff account. Use the 6-digit verification code below to complete your password reset:
                        </p>

                        {{-- OTP Box --}}
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
                            <tr>
                                <td align="center" style="background-color:#eef7f1;border:1.5px dashed #2f8a57;border-radius:14px;padding:22px 16px;">
                                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;color:#1f6f43;margin-bottom:8px;">
                                        Your One-Time Password
                                    </div>
                                    <div style="font-family:'Courier New',Courier,monospace;font-size:34px;font-weight:800;letter-spacing:10px;color:#12432a;line-height:1.2;">
                                        {{ $otp }}
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fff7eb;border-radius:10px;border-left:4px solid #ee8c10;margin-bottom:20px;">
                            <tr>
                                <td style="padding:12px 14px;font-size:13px;line-height:1.5;color:#78350f;">
                                    <strong>Valid for 10 minutes.</strong> Do not share this code with anyone.
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0;font-size:13px;line-height:1.6;color:#78716c;">
                            If you did not request a password reset, you can safely ignore this email—your account remains secure.
                        </p>
                    </td>
                </tr>

                {{-- Footer --}}
                <tr>
                    <td style="background-color:#fafaf9;border-top:1px solid #f5f5f4;padding:18px 32px;text-align:center;">
                        <p style="margin:0;font-size:12px;color:#a8a29e;">
                            &copy; {{ date('Y') }} {{ $appName }}. All rights reserved.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
