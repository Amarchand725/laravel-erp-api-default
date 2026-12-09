<?php

namespace App\Console\Commands;

use App\Models\BusinessCategory;
use App\Models\ImportBusiness;
use App\Models\ImportBusinessFile;
use App\Models\State;
use App\Models\Status;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Storage;

class ImportBusinessExcelSheets extends Command
{

    //php artisan excel:import storage/app/importBusinesses
    protected $signature = 'excel:import {path}';

    protected $description = 'Import all excel files from folder';

    public function handle()
    {
        $folder = base_path($this->argument('path'));

        if (!is_dir($folder)) {
            $this->error("Folder not found.");
            return;
        }

        $files = glob($folder . '/*.{xlsx,xls,csv}', GLOB_BRACE);

        foreach ($files as $file) {

            $this->info("Importing : ".basename($file));

            //Adding file to import business file
            // Generate file hash
            // $fileHash = hash_file('sha256', $file->getRealPath());
            $fileHash = hash_file('sha256', $file);

            // Check if this file has already been uploaded
            $exists = ImportBusinessFile::where('file_hash', $fileHash)->exists();

            if ($exists) {
                continue; // or throw new \Exception('File already uploaded.');
            }

            // Store file
            // $fileName = time() . '_' . $file->getClientOriginalName();
            $originalFileName = basename($file);
            $fileName = time() . '_' . $originalFileName;

            // $path = $file->storeAs(
            //     'importBusinesses',
            //     $fileName,
            //     'public'
            // );

            $path = 'importBusinesses/'.$fileName;

            Storage::disk('public')->put(
                $path,
                file_get_contents($file)
            );

            // Save upload record
            // $importFile = ImportBusinessFile::create([
            //     'original_file_name' => $file->getClientOriginalName(),
            //     'stored_file_name'   => $fileName,
            //     'file_path'          => $path,
            //     'file_hash'          => $fileHash,
            //     'file_size'          => $file->getSize(),
            //     'status'             => 'Processing',
            // ]);
            $importFile = ImportBusinessFile::create([
                'original_file_name' => $originalFileName,
                'stored_file_name'   => $fileName,
                'file_path'          => $path,
                'file_hash'          => $fileHash,
                'file_size'          => filesize($file),
                'status'             => 'Processing',
            ]);
            
            $spreadsheet = IOFactory::load($file);
            $worksheetNames = $spreadsheet->getSheetNames();
            
            $sheets = Excel::toArray([], $file);

            $totalRecords = 0;
            $importedRecords = 0;
            $failedRecords = 0;
            
            foreach ($sheets as $sheetIndex => $rows) {
                if (count($rows) <= 1) {
                    continue;
                }

                $totalRecords += count($rows) - 1;

                $sheetName = $worksheetNames[$sheetIndex] ?? 'Unknown';
                
                $header = array_map(function ($item) {
                    return strtolower(trim($item));
                }, $rows[0]);

                $statusId = Status::where('model', 'BusinessCategory')
                    ->where('name', 'Active')
                    ->value('id');

                $importBusinessStatusId = Status::where('model', 'ImportBusiness')
                    ->where('name', 'Pending')
                    ->value('id');

                $businessCategory = BusinessCategory::firstOrCreate(
                    ['name' => trim($sheetName)],
                    ['status_id' => $statusId]
                );

                $businessCategoryId = $businessCategory->id;

                foreach (array_slice($rows, 1) as $row) {
                    try {
                        if (empty(array_filter($row))) {
                            continue;
                        }

                        $data = array_combine($header, $row);
                        
                        $state = State::where('name', 'like', '%' . trim($data['state']) . '%')->first();
                        $state_id = null;
                        if(!empty($state)){
                            $state_id = $state->id;
                        }

                        $name = preg_replace('/\s+/', ' ', trim($data['name'] ?? ''));
                        $phone = preg_replace('/\D/', '', $data['phone'] ?? '');

                        $ifNotExist = ImportBusiness::where('name', $name)->where('phone', $phone)->first();
                        if(empty($ifNotExist) && !empty($name) && !empty($phone)){
                            $importBusiness = ImportBusiness::firstOrNew([
                                'name' => $name,
                                'phone' => $phone,
                            ]);

                            $importBusiness->file_name = basename($file);
                            $importBusiness->sheet_name = $sheetName;
                            $importBusiness->state_id = $state_id;
                            $importBusiness->business_category_id = $businessCategoryId;
                            $importBusiness->status_id = $importBusinessStatusId;
                            $importBusiness->address = trim($data['address'] ?? '');

                            $importBusiness->save();

                            $importedRecords++;
                        }
                    } catch (\Throwable $e) {
                        $failedRecords++;

                        $importFile->update([
                            'status' => 'Failed',
                            'error_message' => $e->getMessage(),
                            'total_records' => $totalRecords,
                            'imported_records' => $importedRecords,
                            'failed_records' => $failedRecords,
                        ]);

                        Log::error($e->getMessage());
                    }
                }

                $this->info($sheetName. " Imported ".($sheetIndex + 1));
            }

            $importFile->update([
                'status' => 'Completed',
                'total_records' => $totalRecords,
                'imported_records' => $importedRecords,
                'failed_records' => $failedRecords,
            ]);
        }

        $this->info("Completed.");
    }
}