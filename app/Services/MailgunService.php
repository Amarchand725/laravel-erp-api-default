<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class MailgunService
{
    protected $domain;
    protected $apiKey;
    protected $endpoint;

    public function __construct()
    {
        $this->domain = env('MAILGUN_DOMAIN');
        $this->apiKey = env('MAILGUN_API_KEY');
        $this->endpoint = env('MAILGUN_ENDPOINT') . '/' . $this->domain . '/messages';
    }

    public function sendEmail($to, $subject, $htmlBody, $fromName = null, $fromEmail = null)
    {
        $fromName = $fromName ?? env('MAILGUN_FROM_NAME');
        $fromEmail = $fromEmail ?? env('MAILGUN_FROM_EMAIL');

        $postData = [
            'from' => "{$fromName} <{$fromEmail}>",
            'to' => $to,
            'subject' => $subject,
            'html' => $htmlBody,
        ];

        // Use basic auth with curl
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->endpoint);
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($ch, CURLOPT_USERPWD, 'api:' . $this->apiKey);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return true;
        } else {
            Log::error('Mailgun API failed', ['response' => $response]);
            return false;
        }
    }
}