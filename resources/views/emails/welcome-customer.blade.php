<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to AdwumaCheck Ghana</title>
</head>
<body style="margin:0; padding:0; background-color:#F8FAFC; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0F172A;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F8FAFC; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px; background-color:#FFFFFF; border:1px solid #E2E8F0; border-radius:16px; overflow:hidden;">
                    <tr>
                        <td style="padding:28px 32px 20px 32px; border-bottom:1px solid #E2E8F0; text-align:center;">
                            <table role="presentation" align="center" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="vertical-align:middle; padding-right:12px;">
                                        <x-logo :size="52" />
                                    </td>
                                    <td style="vertical-align:middle; text-align:left;">
                                        <span style="font-size:22px; font-weight:800; color:#166534; letter-spacing:-0.02em;">
                                            AdwumaCheck Ghana
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px 32px;">
                            <h1 style="margin:0 0 12px 0; font-size:20px; font-weight:800; color:#0F172A;">
                                Akwaaba, {{ $user->name }}!
                            </h1>
                            <p style="margin:0 0 16px 0; font-size:15px; line-height:1.6; color:#334155;">
                                Your AdwumaCheck Ghana account is ready with phone <span style="font-family:monospace; font-weight:700; color:#0F172A;">{{ $user->phone }}</span> — every artisan is <strong>ID Checked</strong> and your money is held safely until the work is done.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; margin-bottom:24px;">
                                <tr>
                                    <td style="padding:16px 20px; font-size:14px; line-height:1.6; color:#334155;">
                                        <p style="margin:0 0 8px 0;"><strong style="color:#166534;">1. 4-Digit Gate Code:</strong> Give this code at your door when your artisan arrives to start work.</p>
                                        <p style="margin:0 0 8px 0;"><strong style="color:#166534;">2. Before &amp; After Photos:</strong> Your artisan uploads photos and sends an Extra Materials Request if parts are needed.</p>
                                        <p style="margin:0;"><strong style="color:#A16207;">3. 4-Digit Finish Code:</strong> Share this code only after you inspect and approve the finished work.</p>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 auto 20px auto;">
                                <tr>
                                    <td style="border-radius:12px; background-color:#166534;">
                                        <a href="{{ $directoryUrl }}" style="display:inline-block; padding:13px 26px; font-size:15px; font-weight:700; color:#FFFFFF; text-decoration:none;">
                                            Find Artisans &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
