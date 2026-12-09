<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ESignService;
use App\Models\ESignTemplateType;
use App\Models\ESignTemplate;

class SyncESignTemplates extends Command
{
    protected $signature = 'esign:sync-templates';
    protected $description = 'Sync templates from eSign API into local database';

    public function handle()
    {
        $this->info('Starting eSign template sync...');

        try {
            $service = app(ESignService::class);

            $response = $service->esignTemplateList();
            $templates = $response['data'] ?? [];

            foreach ($templates as $templateData) {

                // $typeId = ESignTemplateType::where('name', $templateData['type'] ?? null)->value('id');

                // if (!$typeId) {
                //     $this->warn("Skipping template (type not found): " . ($templateData['title'] ?? 'unknown'));
                //     continue;
                // }
                
                $type = ESignTemplateType::firstOrCreate(
                [
                    'name' => $templateData['type'] ?? 'unknown',
                ],
                [
                    'name' => $templateData['type'] ?? 'unknown',
                    'uuid' => (string) \Illuminate\Support\Str::uuid(),
                ]
            );

            $typeId = $type->id;

                ESignTemplate::updateOrCreate(
                    [
                        'template_id' => $templateData['id'] ?? null,
                    ],
                    [
                        'title' => $templateData['title'] ?? 'Untitled',
                        'e_sign_template_type_id' => $typeId,
                        'personal_payload' => $templateData['payload'] ?? [],
                        'is_default' => !empty($templateData['is_default']),
                    ]
                );

                $this->info("Synced: " . ($templateData['title'] ?? 'unknown'));
            }

            $this->info('eSign template sync completed successfully.');

        } catch (\Exception $e) {
            $this->error('Sync failed: ' . $e->getMessage());
        }
    }
}