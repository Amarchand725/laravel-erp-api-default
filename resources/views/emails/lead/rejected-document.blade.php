<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Document Rejected</title>
</head>

<body style="margin:0;padding:0;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f4f7fb">
    <tr>
        <td align="center" style="padding:40px 15px;">

            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"
                   style="background:#ffffff;border:1px solid #e5e7eb;">

                <!-- Header -->
                <tr>
                    <td align="center" bgcolor="#dc3545" style="padding:35px 20px;">

                        <img src="{{ asset('company-branding/white-logo.png') }}"
                             alt="{{ config('app.name') }}"
                             width="180"
                             style="display:block;border:0;max-width:180px;">

                        <h1 style="margin:25px 0 10px;font-size:32px;color:#ffffff;font-weight:bold;">
                            Document Rejected
                        </h1>

                        <p style="margin:0;font-size:16px;color:#fee2e2;line-height:24px;">
                            Action is required to continue your application.
                        </p>

                    </td>
                </tr>


                <!-- Body -->
                <tr>
                    <td style="padding:40px;">

                        <p style="margin:0 0 20px;font-size:18px;color:#111827;">
                            Dear <strong>{{ $customerName ?? 'Customer' }}</strong>,
                        </p>


                        <p style="margin:0 0 20px;font-size:16px;color:#4b5563;line-height:28px;">
                            We have reviewed the document submitted by you.
                            Unfortunately, the document could not be approved at this time.
                        </p>


                        <!-- Document Details -->
                        <table width="100%" cellpadding="0" cellspacing="0" border="0"
                               style="border:1px solid #e5e7eb;background:#f9fafb;margin:30px 0;">

                            <tr>
                                <td bgcolor="#dc3545"
                                    style="padding:14px 20px;font-size:18px;font-weight:bold;color:#ffffff;">
                                    Document Details
                                </td>
                            </tr>

                            <tr>
                                <td style="padding:20px;font-size:16px;color:#374151;">

                                    <strong>Title:</strong>

                                    <span style="color:#111827;">
                                        {{ $documentTitle }}
                                    </span>

                                </td>
                            </tr>

                        </table>


                        <!-- Rejection Reason -->
                        <table width="100%" cellpadding="0" cellspacing="0" border="0"
                               style="background:#fff5f5;border-left:5px solid #dc3545;margin-bottom:30px;">

                            <tr>
                                <td style="padding:20px;">

                                    <p style="margin:0 0 10px;font-size:16px;font-weight:bold;color:#721c24;">
                                        Reason for Rejection
                                    </p>

                                    <p style="margin:0;font-size:15px;color:#721c24;line-height:24px;">
                                        {{ $reason }}
                                    </p>

                                </td>
                            </tr>

                        </table>


                        <p style="margin:0 0 20px;font-size:16px;color:#4b5563;line-height:28px;">
                            Please review the rejection reason above, make the necessary corrections,
                            and upload the updated document again.
                        </p>


                        <p style="margin:0 0 30px;font-size:16px;color:#4b5563;line-height:28px;">
                            If you need any assistance or have questions regarding this request,
                            our support team will be happy to help.
                        </p>


                        <p style="margin-top:35px;font-size:16px;color:#111827;line-height:28px;">
                            Regards,<br>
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