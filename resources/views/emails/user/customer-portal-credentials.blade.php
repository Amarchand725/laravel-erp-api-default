<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome to {{ config('app.name') }}</title>
</head>

<body style="margin:0;padding:0;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f4f7fb">
    <tr>
        <td align="center" style="padding:40px 15px;">

            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"
                   style="background:#ffffff;border:1px solid #e5e7eb;">

                <!-- Header -->
                <tr>
                    <td align="center" bgcolor="#0F4C81" style="padding:35px 20px;">

                        <img src="{{ asset('company-branding/white-logo.png') }}"
                             alt="{{ config('app.name') }}"
                             width="180"
                             style="display:block;border:0;max-width:180px;">

                        <h1 style="margin:25px 0 10px;font-size:32px;color:#ffffff;font-weight:bold;">
                            Welcome to {{ config('app.name') }}
                        </h1>

                        <p style="margin:0;font-size:16px;color:#dbeafe;line-height:24px;">
                            Your customer portal is ready to use.
                        </p>

                    </td>
                </tr>

                <!-- Body -->
                <tr>
                    <td style="padding:40px;">

                        <p style="margin:0 0 20px;font-size:18px;color:#111827;">
                            Hello <strong>{{ $user->name }}</strong>,
                        </p>

                        <p style="margin:0 0 20px;font-size:16px;color:#4b5563;line-height:28px;">
                            Your portal account has been created successfully.
                            We are excited to welcome you to
                            <strong>{{ config('app.name') }}</strong>.
                        </p>

                        <p style="margin:0 0 30px;font-size:16px;color:#4b5563;line-height:28px;">
                            Please use the credentials below to access your customer portal.
                        </p>

                        <!-- Credentials -->
                        <table width="100%" cellpadding="0" cellspacing="0" border="0"
                               style="border:1px solid #d1d5db;background:#f9fafb;margin-bottom:35px;">

                            <tr>
                                <td colspan="2"
                                    bgcolor="#2563EB"
                                    style="padding:14px 20px;font-size:18px;font-weight:bold;color:#ffffff;">
                                    Login Credentials
                                </td>
                            </tr>

                            <tr>
                                <td width="150"
                                    style="padding:15px 20px;border-top:1px solid #e5e7eb;font-weight:bold;color:#374151;">
                                    Email
                                </td>

                                <td style="padding:15px 20px;border-top:1px solid #e5e7eb;color:#111827;">
                                    {{ $user->email ?? 'N/A' }}
                                </td>
                            </tr>

                            <tr>
                                <td style="padding:15px 20px;border-top:1px solid #e5e7eb;font-weight:bold;color:#374151;">
                                    Password
                                </td>

                                <td style="padding:15px 20px;border-top:1px solid #e5e7eb;color:#111827;">
                                    {{ $password ?? 'N/A' }}
                                </td>
                            </tr>

                        </table>

                        <!-- Security Notice -->
                        <table width="100%" cellpadding="0" cellspacing="0" border="0"
                               style="background:#eef6ff;border-left:4px solid #2563EB;margin-bottom:35px;">

                            <tr>
                                <td style="padding:18px 20px;font-size:15px;color:#374151;line-height:24px;">
                                    <strong>Security Tip:</strong><br>
                                    For your security, we recommend changing your password after your first login.
                                </td>
                            </tr>

                        </table>

                        <!-- Button -->
                        <table cellpadding="0" cellspacing="0" border="0" align="center">
                            <tr>
                                <td bgcolor="#2563EB" style="border-radius:4px;">

                                    <a href="{{ $portalUrl }}"
                                       style="display:inline-block;padding:14px 35px;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;">
                                        Login to Portal
                                    </a>

                                </td>
                            </tr>
                        </table>

                        <p style="margin:40px 0 0;font-size:16px;color:#4b5563;line-height:28px;">
                            If you have any questions or need assistance, our support team is always happy to help.
                        </p>

                        <p style="margin-top:35px;font-size:16px;color:#111827;line-height:28px;">
                            Best Regards,<br>
                            <strong>{{ config('app.name') }} Team</strong>
                        </p>

                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td align="center"
                        bgcolor="#f9fafb"
                        style="padding:25px;border-top:1px solid #e5e7eb;">

                        <p style="margin:0;font-size:13px;color:#6b7280;">
                            © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
                        </p>

                        <p style="margin:10px 0 0;font-size:13px;color:#9ca3af;">
                            This is an automated email. Please do not reply directly to this message.
                        </p>

                        @if($user->is_subscribed==1)
                            <br>
                            
                            <a href="{{ route('unsubscribe', [
                                    'unsubscribe_token' => $user->unsubscribe_token
                                ]) }}"
                            style="color:#2563EB;text-decoration:none;">
                                Unsubscribe
                            </a>
                        @endif

                    </td>
                </tr>

            </table>

        </td>
    </tr>
</table>

</body>
</html>