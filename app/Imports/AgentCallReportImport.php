<?php

namespace App\Imports;

use App\Models\AgentCallReport;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class AgentCallReportImport implements ToCollection
{
    /**
    * @param Collection $collection
    */
    public function collection(Collection $rows)
    {
        $status_id = Status::where('model', 'AgentAssignedNumber')
            ->where('name', 'Active')
            ->value('id');

        foreach ($rows as $index => $row) {

            // Skip header row
            if ($index === 0) continue;

            $agent = User::where('email', $row[0])->first();

            if (!$agent) continue;

            $talkTimeSeconds = ($row[4] * 3600) + ($row[5] * 60);

            // ✅ Check if number already exists
            $assignedNumber = $agent->assignedNumbers()
                ->where('phone_number', $row[7])
                ->first();

            // ✅ Create only if not exists
            if (!$assignedNumber) {
                $assignedNumber = $agent->assignedNumbers()->create([
                    'user_id' => $agent->id,
                    'status_id' => $status_id,
                    'phone_number' => $row[7],
                ]);
            }


            AgentCallReport::updateOrCreate(
                [
                    'user_id' => $agent->id,
                    'report_date' => $row[1],
                ],
                [
                    'no_of_dials' => $row[2],
                    'answered_calls' => $row[3],
                    'call_duration' => $talkTimeSeconds,
                    'interested_leads' => $row[6],
                    'dialed_from_assigned_number_id' => $assignedNumber->id,
                ]
            );
        }
    }
}
