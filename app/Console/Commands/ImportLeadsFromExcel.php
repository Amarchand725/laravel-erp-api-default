<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Imports\LeadsImport;

class ImportLeadsFromExcel extends Command
{
    // php artisan leads:import "storage/app/leads.xlsx"

    protected $signature = 'leads:import {file}';
    protected $description = 'Import leads from excel file';

    public function handle()
    {
        $file = $this->argument('file');

        (new LeadsImport)->import($file);

        $this->info('Leads imported successfully!');
    }
}