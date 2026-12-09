<?php

return [
    'meeting_event_webhook_api' => 'https://e8ce90478ecb385ae.techheads.io/webhook/0db5b9fa-597c-40cb-8d2a-45a9bf701017',
    'e_sign_base_url' => 'https://esignatures.com/api',
    'e_sign_secret_token' => '027391be-37b4-406a-83fd-cf8f165e5957',
    'mode' => 'test',
    'esign-webhook-response' => env('APP_URL', 'localhost:8000'),
    'e_sign_template_title' => env('E_SIGN_TEMPLATE_TITLE'),
    'client_login_portal_base_url' => env('CLIENT_PORTAL_URL'),
    'front_app_base_url' => env('FRONT_APP_URL'),
];
