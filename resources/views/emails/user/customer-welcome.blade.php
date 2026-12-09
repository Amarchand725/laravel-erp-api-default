<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Welcome to {{ config('app.name') }}</title>
</head>
<body style="margin:0;padding:40px 0;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;">

<table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center">

            <table width="650" cellpadding="0" cellspacing="0"
                   style="background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 8px 25px rgba(0,0,0,.08);">

                <!-- Header -->
                <tr>
                    <td align="center"
                        style="background:linear-gradient(135deg,#0F4C81,#2563EB);padding:35px;">

                        <img src="{{ asset('company-branding/white-logo.png') }}"
                             style="max-width:180px;" alt="Revive Pay Logo">

                        {{-- <h1 style="margin:25px 0 10px;color:#ffffff;font-size:34px;">
                            Welcome!
                        </h1> --}}

                        <p style="margin:0;color:#dbeafe;font-size:16px;">
                            We're excited to have you with us.
                        </p>

                    </td>
                </tr>

                <!-- Body -->
                <tr>
                    <td style="padding:45px;">

                        <p style="font-size:18px;color:#1f2937;">
                            Dear {{ $user->name }},
                        </p>

                        <p style="color:#4b5563;font-size:16px;line-height:28px;">
                            Thank you for choosing us as your payment processing partner!
                            We are excited to have you with us and look forward to supporting your business with reliable, secure, and efficient payment solutions.
                        </p>

                        <p style="color:#4b5563;font-size:16px;line-height:28px;">
                            To ensure you receive the highest level of service, we are pleased to introduce your dedicated Key Account Manager, who will be your primary point of contact throughout your journey with us.
                        </p>

                        <!-- Next Steps -->
                        {{-- <table width="100%"
                               style="background:#f8fafc;border-left:5px solid #2563EB;border-radius:8px;margin:35px 0;">
                            <tr>
                                <td style="padding:25px;">

                                    <h3 style="margin-top:0;color:#111827;">
                                        Your Key Account Manager
                                    </h3>

                                    <p style="margin:12px 0;color:#374151;">
                                        <strong>Name: </strong>
                                    </p>

                                    <p style="margin:12px 0;color:#374151;">
                                        <strong>Phone: </strong>
                                    </p>

                                    <p style="margin:12px 0;color:#374151;">
                                        <strong>Email: </strong>
                                    </p>

                                </td>
                            </tr>
                        </table> --}}

                        <!-- Next Steps -->
                        <table width="100%"
                               style="background:#f8fafc;border-left:5px solid #2563EB;border-radius:8px;margin:35px 0;">
                            <tr>
                                <td style="padding:25px;">

                                    <h4 style="margin-top:0;color:#111827;">
                                        Your Key Account Manager is available to assist you with:
                                    </h4>

                                    <p style="margin:12px 0;color:#374151;">
                                        ✔ POS terminal setup and activation
                                    </p>

                                    <p style="margin:12px 0;color:#374151;">
                                        ✔ Funding and settlement inquiries
                                    </p>

                                    <p style="margin:12px 0;color:#374151;">
                                        ✔ Rate and billing questions
                                    </p>
                                    
                                    <p style="margin:12px 0;color:#374151;">
                                        ✔ Account updates and future business growth opportunities
                                    </p>

                                </td>
                            </tr>
                        </table>

                        <p style="color:#4b5563;font-size:16px;line-height:28px;">
                            Our commitment is to provide fast, responsive support so you can focus on running your business while we take care of your payment processing needs.
                        </p>
                        <p style="color:#4b5563;font-size:16px;line-height:28px;">
                            If you have any questions or need assistance at any time, please don't hesitate to contact your Key Account Manager or reply directly to this email. We're always here to help.
                        </p>

                        <p style="color:#4b5563;font-size:16px;line-height:28px;">
                            Thank you once again and we appreciate your trust and look forward to building a long-lasting relationship with you.
                        </p>

                        <p style="margin-top:40px;color:#111827;">
                            Warm regards,<br><br >
                            {{ config('app.name') }} <br>
                            {{ $company->phone ?? '' }}<br>
                            {{ $company->email ?? '' }}
                        </p>

                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td align="center"
                        style="background:#f8fafc;padding:25px;color:#6b7280;font-size:13px;">

                        © {{ date('Y') }} {{ config('app.name') }}.
                        All rights reserved.

                        <br><br>
                        
                        @if($user->is_subscribed==1)
                            You're receiving this email because you have an account with us.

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