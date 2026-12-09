<?php

namespace App\Imports;

use App\Models\Brand;
use App\Models\Company;
use App\Models\Lead;
use App\Models\LeadQuiz;
use App\Models\Source;
use App\Models\Status;
use App\Models\User;
use Maatwebsite\Excel\Concerns\ToCollection;
use Illuminate\Support\Collection;

use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Carbon\Carbon;

class LeadsSheetImport implements ToCollection
{
    protected $sheetName;

    public function __construct($sheetName = null)
    {
        $this->sheetName = $sheetName;
    }

    public function collection(Collection $rows)
    {
        $insertedCount = 0;
        $rows = $rows->take(350);

        $brandId = Brand::where('name', 'Revive Pay')->value('id');
        $companyId = Company::where('name', 'Revive Pay')->value('id');
        $defaultAdminId = User::where('username', 'admin_user')->value('id');

        $header = [];
        foreach ($rows as $index => $row) {
            // skip header row (first row)
            if ($index == 0) {
                $header = $row; // store questions row
                continue;
            }

            // ✅ Skip completely empty rows
            if (collect($row)->filter()->isEmpty()) {
                continue;
            }
            
            $model = new Lead();
            $createdAt = now();

            if (isset($row[1]) && $row[1] !== null && $row[1] !== '' && $row[1] != 0) {
                try {
                    if (is_numeric($row[1])) {
                        $createdAt = Carbon::instance(
                            ExcelDate::excelToDateTimeObject($row[1])
                        );
                    } else {
                        $createdAt = Carbon::parse($row[1]);
                    }

                    // Optional: prevent 1970 fallback explicitly
                    if ($createdAt->year <= 1970) {
                        $createdAt = now();
                    }

                    $createdAt->setTime(now()->hour, now()->minute, now()->second);

                } catch (\Exception $e) {
                    $createdAt = now(); // fallback if parsing fails
                }
            }

            // main lead data mapping (adjust if needed)
            $payload = [
                'source_id' => $this->resolveSource($row[7]),
                'brand_id' => $brandId,
                'company_id' => $companyId,
                'dba_name'      => $row[2] ?? null,
                'name'      => $row[3] ?? null,
                'phone'    => $row[5] ?? null,
                'description'   => $row[9] ?? null,
                'created_at' => $createdAt,
            ];

            // fill & save lead
            $model->toFill($payload);
            $model->save();

            // $leadQuizQA = $this->getLeadQuizAnswers($row, $header);
            // if (!empty($leadQuizQA)) {
            //     foreach ($leadQuizQA as $item) {
            //         $quizId = LeadQuiz::where('question', $item['question'])->value('id');

            //         if ($quizId && filled($item['answer'])) {
            //             $model->leadQuizAnswer()->create([
            //                 'lead_quiz_id' => $quizId,
            //                 'answer' => $item['answer'],
            //             ]);
            //         }
            //     }
            // }

            /*
            * STATUS LOG (same as your repository logic)
            */
            $logStatuses = [
                'model_id'   => $model->id,
                'model_type' => $model->getMorphClass(),
                'status_id'  => $this->resolveStatus($row[10]),
                'description'  => $row[11] ?? null,
                'created_at'  => $createdAt,
            ];

            $log = $model->statusLogs()->firstOrNew();
            $log->toFill($logStatuses);
            $log->save();

            /*
            * LEAD ASSIGNEES (log relation)
            */
            $assignees = [];

            $assigneeName = trim($row[8]);
            
            if (!empty($assigneeName)) {
                $userId = $this->getAssign($assigneeName);

                if (!empty($userId)) {
                    $assignees[] = $userId;
                } else {
                    $assignees[] = $defaultAdminId;
                }
            } else {
                $assignees[] = $defaultAdminId;
            }

            $lead_assignees = collect($assignees)
                ->map(function ($user) use ($createdAt) {
                    return [
                        'assignee_id' => is_array($user) ? $user['id'] : $user,
                        'created_at' => $createdAt,
                    ];
                })->toArray();
                
            if (!empty($lead_assignees)) {
                $log->leadAssignees()->createMany($lead_assignees);
            }

            /*
            * ASSIGN USERS TO LEAD (pivot)
            */
            $assignees = array_filter($assignees); 
            $model->assignees()->sync($assignees);

            // ✅ count only successful inserts
            if ($model->exists) {
                $insertedCount++;
            }
        }
        echo "Sheet: {$this->sheetName} | Inserted: {$insertedCount}" . PHP_EOL;
    }

    public function getLeadQuizAnswers($row, $header)
    {
        $answers = collect($row)->slice(12)->values();
        $questions = collect($header)->slice(12)->values();

        return $answers->map(function ($answer, $index) use ($questions) {
            return [
                'question' => $questions[$index] ?? null,
                'answer'   => $answer,
            ];
        })
        ->filter(fn($item) => filled($item['answer'])) // remove empty
        ->values()
        ->toArray();
    }

    public function getAssign($assigneeName)
    {
        $normalized = strtolower(trim($assigneeName));

        $aliases = [
            'muhammad noman'  => 'Muhammad Nouman',
            'muhammad nouman' => 'Muhammad Nouman',
        ];

        $finalName = $aliases[$normalized] ?? $assigneeName;

        return User::where('name', $finalName)->value('id');
    }

    public function resolveStatus($status){
        return Status::where("model", "Lead")->where('name', $status)->value('id') ?? '';
    }

    public function resolveAssignees($assignee){
        return User::where('name', $assignee)->value('id') ?? null;
    }
    
    public function resolveSource($source){
        return Source::where('name', $source)->value('id') ?? null;
    }
}