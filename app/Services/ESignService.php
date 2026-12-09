<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ESignService
{
    private string $baseUrl;
    private string $token;

    const PERMANENT_TEMPLATE = [
        "e42a32ff-059f-4c86-9bc6-5d821445ae7f",
        "0298cfda-dfd4-4d69-835d-02252aee1b10",
        "f16e8f46-7e2e-4897-b761-a14191f6d780",
        "6ecfd530-f960-402d-83a8-f4d8118ab47e",
        "e994acff-1ddc-47ea-89e8-9b914f321958",
        "b6674385-a20b-4727-ae76-13e7f449b161",
        "1fcac3e6-84aa-442a-a8a8-8140ff6c5103"
    ];

    public function __construct()
    {
        $this->token = config('system.e_sign_secret_token');
        $this->baseUrl = rtrim(config('system.e_sign_base_url'), '/');
    }

    /*
    |--------------------------------------------------------------------------
    | HTTP CORE
    |--------------------------------------------------------------------------
    */
    private function request()
    {
        return Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ]);
    }

    private function handleResponse($response)
    {
        if (!$response->successful()) {
            throw new \Exception('eSign API Error: ' . $response->body());
        }

        return $response->json();
    }

    /*
    |--------------------------------------------------------------------------
    | GET ALL TEMPLATES
    |--------------------------------------------------------------------------
    */
    public function esignTemplateList()
    {
        $url = $this->baseUrl . "/templates?token=" . $this->token;

        $response = $this->request()->get($url);

        return $this->handleResponse($response);
    }

    /*
    |--------------------------------------------------------------------------
    | GET SINGLE TEMPLATE (IMPORTANT)
    |--------------------------------------------------------------------------
    */
    public function getTemplate(string $templateUuid)
    {
        $url = $this->baseUrl . "/templates/{$templateUuid}?token=" . $this->token;

        $response = $this->request()->get($url);

        return $this->handleResponse($response);
    }

    /*
    |--------------------------------------------------------------------------
    | GET PERMANENT TEMPLATES ONLY
    |--------------------------------------------------------------------------
    */
    public function getPermanentTemplates(): array
    {
        $templates = [];

        foreach (self::PERMANENT_TEMPLATE as $uuid) {
            try {
                $templates[] = $this->getTemplate($uuid);
            } catch (\Exception $e) {
                continue;
            }
        }

        return $templates;
    }

    /*
    |--------------------------------------------------------------------------
    | SEND CONTRACT (MAIN FLOW)
    |--------------------------------------------------------------------------
    */
    public function sendContractToCustomer(array $payload)
    {
        $url = $this->baseUrl . "/contracts";

        $response = $this->request()->post($url, $payload);

        return $this->handleResponse($response);
    }

    /*
    |--------------------------------------------------------------------------
    | BUILD CONTRACT PAYLOAD (CLEAN VERSION)
    |--------------------------------------------------------------------------
    */
    public function buildContractPayload(array $data): array
    {
        $signWebhookRoute = route(
            "system.esign-webhook-response",
            ['contract' => $data['lead']['contract_id']]
        );

        if (app()->isLocal()) {
            $signWebhookRoute = "https://webhook.site/dc6501d9-d364-46d1-8b1f-983b16b76ac1";
        }

        return [
            'test' => config('system.mode') === "test" ? 'yes' : 'no',
            "token" => $this->token,
            "locale" => "en",
            "template_id" => $data['template_id'],
            "expires_in_hours" => 48,
            "custom_webhook_url" => $signWebhookRoute,

            /*
            |--------------------------------------------------------------------------
            | 🔥 IMPORTANT: PLACEHOLDERS / VARIABLES
            |--------------------------------------------------------------------------
            */
            'placeholder_fields' => $data['variables'] ?? [],

            'signers' => [
                [
                    "name" => $data['agent']['name'] ?? '',
                    "email" => $data['agent']['email'] ?? '',
                ],
                [
                    "name" => $data['lead']['name'] ?? '',
                    "email" => $data['lead']['email'] ?? '',
                    "mobile" => $data['lead']['mobile'] ?? ''
                ]
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PLACEHOLDER EXTRACTOR (FROM TEMPLATE JSON)
    |--------------------------------------------------------------------------
    */
    public function extractPlaceholders(array $template): array
    {
        $text = json_encode($template);

        preg_match_all('/\{\{\s*(.*?)\s*\}\}/', $text, $matches);

        return array_values(array_unique($matches[1] ?? []));
    }
}
