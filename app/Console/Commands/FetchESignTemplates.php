<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\ESignTemplate;
use App\Models\Status;
use Carbon\Carbon;

class FetchESignTemplates extends Command
{
    protected $signature = 'e-sign:fetch-templates';
    protected $description = 'Fetch all eSignatures templates and store/update in DB';

    public function handle()
    {
        $this->info("Fetching templates from eSignatures...");

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])
        ->get(config('system.e_sign_base_url').'/templates', [
            'token'  => config('system.e_sign_secret_token')
        ]);

        if (!$response->successful()) {
            return [
                'error' => true,
                'status' => $response->status(),
                'body' => $response->body(),
            ];
        }

        $templates = $response->json('data');
        
        if (empty($templates)) {
            $this->info("No templates found.");
            return 0;
        }

        $status_id = Status::where('model', 'ESignTemplate')->where('name', 'Active')->value('id');
        foreach ($templates as $template) {
            $templateCreatedAt = Carbon::parse($template['created_at']);
            ESignTemplate::updateOrCreate(
                ['template_id' => $template['template_id']],
                [
                    'title' => $template['title'] ?? null,
                    'status_id' => $status_id,
                    'template_created_at' => $templateCreatedAt ?? null,
                    'payload' => $template['labels'] ?? [],
                ]
            );
        }

        $this->info("Templates synced successfully. Total: " . count($templates));
        return 0;
    }
}