<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;

class StatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            //Dba
            ['model' => 'Dba', 'name' => 'under-writing'],
            ['model' => 'Dba', 'name' => 'pending'],
            ['model' => 'Dba', 'name' => 'sales-pending'],
            ['model' => 'Dba', 'name' => 'complete'],
            ['model' => 'Dba', 'name' => 'in-process'],
            ['model' => 'Dba', 'name' => 'declined'],
            ['model' => 'Dba', 'name' => 'approved'],
            
            //User
            ['model' => 'User', 'name' => 'active'],
            ['model' => 'User', 'name' => 'de-active'],

            //Customer
            ['model' => 'Customer', 'name' => 'active'],
            ['model' => 'Customer', 'name' => 'de-active'],

            //Team
            ['model' => 'Team', 'name' => 'active'],
            ['model' => 'Team', 'name' => 'de-active'],

            //Lead
            ['model' => 'Lead', 'name' => 'Pending'],
            ['model' => 'Lead', 'name' => 'New Lead'],
            ['model' => 'Lead', 'name' => 'Live Transfer'],
            ['model' => 'Lead', 'name' => 'In Process'],
            ['model' => 'Lead', 'name' => 'Follow up'],
            ['model' => 'Lead', 'name' => 'Meeting'],
            ['model' => 'Lead', 'name' => 'Not Interested'],
            ['model' => 'Lead', 'name' => 'Declined'],
            ['model' => 'Lead', 'name' => 'Sale Generated'],
            ['model' => 'Lead', 'name' => 'On Hold'],
            ['model' => 'Lead', 'name' => 'Approved'],
            ['model' => 'Lead', 'name' => 'Call Back'],
            ['model' => 'Lead', 'name' => 'Decline'],
            ['model' => 'Lead', 'name' => 'Differ'],
            ['model' => 'Lead', 'name' => 'Submitted'],
            ['model' => 'Lead', 'name' => 'Document Receive'],

            ['model' => 'Lead', 'name' => 'Follow Up (L)'],
            ['model' => 'Lead', 'name' => 'Follow Up (C)'],
            ['model' => 'Lead', 'name' => 'QC Approved'],
            ['model' => 'Lead', 'name' => 'QC Declined'],
            ['model' => 'Lead', 'name' => 'IUW Approved'],
            ['model' => 'Lead', 'name' => 'IUW Declined'],
            ['model' => 'Lead', 'name' => 'Hold IUW'],
            ['model' => 'Lead', 'name' => 'Resolved IUW'],
            ['model' => 'Lead', 'name' => 'Resolved (MSP)'],
            ['model' => 'Lead', 'name' => 'Resolved (Lease)'],
            ['model' => 'Lead', 'name' => 'Resolved (Equipment)'],
            ['model' => 'Lead', 'name' => 'Equipment Activated'],
            ['model' => 'Lead', 'name' => 'Equipment not activated'],
            ['model' => 'Lead', 'name' => 'Submitted (MSP)'],
            ['model' => 'Lead', 'name' => 'Submitted (Lease)'],
            ['model' => 'Lead', 'name' => 'Submitted (Equipment)'],
            ['model' => 'Lead', 'name' => 'Submitted (MSP+LEASE)'],
            ['model' => 'Lead', 'name' => 'Hold (MSP)'],
            ['model' => 'Lead', 'name' => 'Hold (Lease)'],
            ['model' => 'Lead', 'name' => 'Hold (Equipment)'],
            ['model' => 'Lead', 'name' => 'Declined (MSP)'],
            ['model' => 'Lead', 'name' => 'Declined (Lease)'],
            ['model' => 'Lead', 'name' => 'Declined (Equipment)'],
            ['model' => 'Lead', 'name' => 'Equipment shipped'],
            ['model' => 'Lead', 'name' => 'Equipment not shipped'],
            ['model' => 'Lead', 'name' => 'MSP Issue'],
            ['model' => 'Lead', 'name' => 'SQL(Sales Qualify Lead)'],
            ['model' => 'Lead', 'name' => 'Qualified'],
            ['model' => 'Lead', 'name' => 'Not Qualified'],

            //Meeting
            ['model' => 'Meeting', 'name' => 'Upcoming'],
            ['model' => 'Meeting', 'name' => 'Missed'],
            ['model' => 'Meeting', 'name' => 'Rescheduled'],
            ['model' => 'Meeting', 'name' => 'Completed'],

            //Issue
            ['model' => 'Issue', 'name' => 'Pending'],
            ['model' => 'Issue', 'name' => 'Solved'],
            ['model' => 'Issue', 'name' => 'Unsolved'],
            ['model' => 'Issue', 'name' => 'Unsolvable'],

            //Equipment
            ['model' => 'Equipment', 'name' => 'Activated'],
            ['model' => 'Equipment', 'name' => 'Not Activated'],
            ['model' => 'Equipment', 'name' => 'Pending'],
            ['model' => 'Equipment', 'name' => 'In Transit'],
            ['model' => 'Equipment', 'name' => 'Rejected'],
            ['model' => 'Equipment', 'name' => 'Returned'],
            ['model' => 'Equipment', 'name' => 'Delivered'],

            //E-Sign Template
            ['model' => 'ESignTemplate', 'name' => 'Active'],
            ['model' => 'ESignTemplate', 'name' => 'De-Active'],

            //Agent Assigned Number
            ['model' => 'AgentAssignedNumber', 'name' => 'Active'],
            ['model' => 'AgentAssignedNumber', 'name' => 'De-Active'],

            //Vendor
            ['model' => 'Vendor', 'name' => 'active'],
            ['model' => 'Vendor', 'name' => 'de-active'],

            //Call Record
            ['model' => 'CallRecord', 'name' => 'Active'],
            ['model' => 'CallRecord', 'name' => 'De-Active'],

            //Service
            ['model' => 'Service', 'name' => 'Active'],
            ['model' => 'Service', 'name' => 'De-Active'],

            //Task Type
            ['model' => 'TaskType', 'name' => 'Active'],
            ['model' => 'TaskType', 'name' => 'De-Active'],
            
            //Task category
            ['model' => 'TaskCategory', 'name' => 'Active'],
            ['model' => 'TaskCategory', 'name' => 'De-Active'],

            //Task
            ['model' => 'Task', 'name' => 'pending'],
            ['model' => 'Task', 'name' => 'in_progress'],
            ['model' => 'Task', 'name' => 'completed'],
            ['model' => 'Task', 'name' => 'closed'],
            ['model' => 'Task', 'name' => 'cancelled'],

            //Task User
            ['model' => 'TaskUser', 'name' => 'Active'],
            ['model' => 'TaskUser', 'name' => 'De-Active'],

            //Business Category
            ['model' => 'BusinessCategory', 'name' => 'Active'],
            ['model' => 'BusinessCategory', 'name' => 'De-Active'],
            
            //ESign Template Type
            ['model' => 'ESignTemplateType', 'name' => 'Active'],
            ['model' => 'ESignTemplateType', 'name' => 'De-Active'],

            //Import Business
            ['model' => 'ImportBusiness', 'name' => 'Pending'],
            ['model' => 'ImportBusiness', 'name' => 'No Response'],
            ['model' => 'ImportBusiness', 'name' => 'Not Interested'],
            ['model' => 'ImportBusiness', 'name' => 'Transferred'],

            //Lease
            ['model' => 'Lease', 'name' => 'Active'],
            ['model' => 'Lease', 'name' => 'De-Active'],
            
            //MerchantServiceProvider
            ['model' => 'MerchantServiceProvider', 'name' => 'Active'],
            ['model' => 'MerchantServiceProvider', 'name' => 'De-Active'],

            //Equipment Model
            ['model' => 'EquipmentModel', 'name' => 'Active'],
            ['model' => 'EquipmentModel', 'name' => 'De-Active'],
        ];
        
        foreach ($data as $item) {
            $status = Status::firstOrNew($item);
            $status->toFill($item);
            $status->save();
        }
    }
}
