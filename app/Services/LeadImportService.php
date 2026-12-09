<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\DB;
use App\Models\Lead;
use App\Models\Source;
use App\Models\Brand;
use App\Models\User;
use App\Models\Status;
use App\Models\Meeting;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;

class LeadImportService
{
    /**
     * Import Excel file and create leads with relationships & logs
     */

    public function import($file)
    {
        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheetCount = $spreadsheet->getSheetCount();

            DB::transaction(function () use ($spreadsheet, $sheetCount) {

                for ($i = 0; $i < $sheetCount; $i++) {
                    $sheet = $spreadsheet->getSheet($i);
                    $rows = $sheet->toArray();

                    foreach ($rows as $index => $row) {
                        if ($index === 0) continue; // Skip header

                        // Skip empty email/phone
                        if (empty($row[2]) && empty($row[3])) continue;

                        // Brand
                        $brand = Brand::firstOrCreate(['name' => $row[7]]);

                        // Check duplicate lead
                        // $existingLead = Lead::where('name', $row[1])
                        //     ->where('phone', $row[3])
                        //     ->first();
                        // if ($existingLead){
                        //     Log::info($existingLead);
                        //     continue;
                        // } 

                        // Source
                        $source_id = !empty($row[6])
                            ? Source::where('name', $row[6])->value('id')
                            : Source::where('name', 'unknown')->value('id');

                        // Created at from Excel date
                        $createdAt = !empty($row[10])
                        ? Carbon::createFromFormat('m/d/Y', $row[10])
                            ->setTimeFromTimeString(now()->format('H:i:s'))
                        : now();
            
                        $lead = new Lead([
                            'dba_name'   => $row[0] ?? null,
                            'name'       => $row[1] ?? 'unknown',
                            'email'      => $row[2] ?? null,
                            'phone'      => $row[3] ?? null,
                            'address'    => $row[4] ?? null,
                            'description'=> $row[5] ?? null,
                            'source_id'  => $source_id ?? null,
                            'brand_id'   => $brand->id ?? null,
                            'created_at' => $createdAt,
                            'updated_at' => $createdAt,
                        ]);

                        $lead->timestamps = false;
                        $lead->save();
                        
                        if (!$lead) continue;

                        // Assignee
                        $assignee_id = null;
                        if (!empty($row[16])) {
                            $assignee = User::where('email', $row[16])->first();
                            $assignee_id = $assignee ? $assignee->id : null;
                        }
                        
                        // Status   
                        $status = null;
                        if (!empty($row[8])) {
                            $status_rec = Status::where('name', $row[8])->first();
                            $status = $status_rec ?? null;
                        } else {
                            $status = Status::where('model', 'Lead')->where('name', 'New Lead')->first();
                        }

                        // Status log
                        $logStatuses = [
                            'status_id' => $status->id ?? null,
                            'assignee_id' => $assignee_id,
                            'model_id' => $lead->id,
                            'model_type' => $lead->getMorphClass(),
                            'date' => date('Y-m-d', strtotime($row[10])) ?? null,
                            'description' => $row[5] ?? null,
                            'created_at' => $createdAt,
                            'updated_at' => $createdAt,
                        ];

                        $log = $lead->statusLogs()->firstOrNew();
                        $log->fill($logStatuses);
                        $log->save();

                        // Assign lead to user
                        if ($assignee_id) {
                            $lead->assignees()->syncWithoutDetaching([$assignee_id]);
                        }

                        // Meeting logic
                        if ($status && strtolower($status->name) === 'meeting' && $assignee_id) {
                            $serverTz = $row[12] ?? config('app.timezone'); 
                            $startDate = Carbon::parse($row[13])->setTimezone($serverTz);
                            $endDate = Carbon::parse($row[14])->setTimezone($serverTz);

                            $conflict = Meeting::whereHas('attendees', function ($q) use ($assignee_id) {
                                $q->where('user_id', $assignee_id);
                            })->where(function ($q) use ($startDate, $endDate) {
                                $q->whereBetween('start_date_time', [$startDate, $endDate])
                                ->orWhereBetween('end_date_time', [$startDate, $endDate]);
                            })->exists();

                            if ($conflict) {
                                throw new \Exception("Attendee already has a meeting scheduled during this time.");
                            }

                            $meeting = $lead->meetings()->create([
                                'start_date_time' => $startDate,
                                'end_date_time' => $endDate,
                                'status_id' => $status->id,
                                'time_zone' => $serverTz,
                                'description' => $row[15] ?? null,
                            ]);

                            $meeting->attendees()->syncWithoutDetaching([$assignee_id]);

                            $log->meeting_id = $meeting->id;
                            $log->save();
                        }
                    }
                }
            });
        } catch (\Throwable $e) {
            Log::error('Lead import failed', [
                'error' => $e->getMessage(),
            ]);

            // ⛔ bubble error to controller
            throw new Exception($e->getMessage());
        }
    }

    /**
     * Download sample Excel file
     */
    public function downloadSample()
    {
        $file = public_path('sample_files/leads_sample.xlsx');
        
        if (file_exists($file)) {
            return Response::download($file, 'leads_sample.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ]);
        }

        abort(404, 'Sample file not found.');
    }
}