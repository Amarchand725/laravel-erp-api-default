<?php

namespace App\Http\Controllers;

use App\Jobs\SendUserCredentialsJob;
use App\Models\Lead;
use App\Models\LogEntityStatus;
use App\Models\Role;
use App\Models\Status;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Exports\UsersCredentialsExport;
use App\Mail\CustomerCredentialEmail;
use App\Mail\CustomerWelcomeEmail;
use App\Models\Attachment;
use App\Models\Team;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Mail;
use App\Mail\UserPortalCredentialsMail;
use App\Models\Company;
use App\Models\ESignTemplate;

class DeveloperController extends Controller
{
    public function getUsers(){
        $nstpUsers = DB::connection('mysql_old')
            ->table('users')
            ->leftJoin('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
            ->leftJoin('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->select(
                'users.*',
                'roles.name as role_name',
            )
            ->get();
        $count = 0;
        foreach($nstpUsers as $nstpUser){
            if($nstpUser->email != 'admin@inoviotech.com'){
                $user = User::firstOrCreate(
                        [
                            'email' => $nstpUser->email,
                        ],
                        [
                            'status_id' => $nstpUser->status_id,
                            'onesignal_player_id' => $nstpUser->onesignal_player_id,
                            'username' => $nstpUser->username,
                            'name' => $nstpUser->name,
                            'sudo_name' => $nstpUser->sudo_name,
                            'gender' => $nstpUser->gender,
                            'dob' => $nstpUser->dob,
                            'phone' => $nstpUser->phone,
                            'password' => $nstpUser->password,
                            'created_at' => $nstpUser->created_at,
                            'updated_at' => $nstpUser->updated_at,
                        ]
                    );

                $user->assignRole($nstpUser->role_name);
                $count++;
            }
        }

        $model = Team::where('name', 'Team Alpha')->first();
        $agentEmails = [
            'maheen@inoviotech.com',
            'rahma.arshad@inoviotech.com',
            'hanzala@inoviotech.com',
            'moosa.butt@inoviotech.com',
            'areesha@inoviotech.com',
            'maaz.ahmed1@inoviotech.com',
            'muhammad.abdullah@inoviotech.com',
            'umer@inoviotech.com',
            'myra@inoviotech.com',
        ];
        $members = User::whereIn('email', $agentEmails)->pluck('id')->toArray();

        if (!empty($members)) {
            $model->members()->syncWithoutDetaching($members);

            // ✅ Notify each member after sync
            $members = User::whereIn('email', $agentEmails)->get(); // Assuming relation: hasMany/belongsToMany
            if ($members && $members->count()) {
                foreach ($members as $member) {
                    $role = $member->pivot->role ?? 'member'; // if using a pivot table with a 'role' field
                    $teamName = $model->name??'N/A';
                    if ($role === 'Sales Lead') {
                        $title = 'Assigned as Team Lead';
                        $message = "You’ve been assigned as the team lead for team '{$teamName}'.";
                        $type = 'assigned_as_lead';
                    } else {
                        $title = 'Added as Team Member';
                        $message = "You’ve been added as a team member under team '{$teamName}'.";
                        $type = 'added_to_team';
                    }

                    $link = rtrim(env('FULL_APP_URL'), '/') . '/teams/' . $model->uuid;

                    $model->notifyUser(
                        $member,
                        $title,
                        $message,
                        $link,
                        $type
                    );

                    // OneSignal push
                    if ($member->onesignal_player_id) {
                        sendOneSignal(
                            $member->onesignal_player_id,
                            $title,
                            $message,
                            $link
                        );
                    }
                }
            }
        }

        return 'User registered '.$count;
    }

    public function insertingData(){
        /* Getting data from central database and inserting current database
        set old & new database in .env & database.php

        # Old database .env
        DB_OLD_CONNECTION=mysql_old
        DB_OLD_HOST=127.0.0.1
        DB_OLD_DATABASE=live_db_revivepay
        DB_OLD_USERNAME=root
        DB_OLD_PASSWORD=

        #current database .env
        DB_CONNECTION=mysql
        DB_HOST=127.0.0.1
        DB_PORT=3306
        DB_DATABASE=fresh_db_revive_pay
        DB_USERNAME=root
        DB_PASSWORD=

        #database.php
        'mysql_old' => [
            'driver' => 'mysql',
            'host' => env('DB_OLD_HOST', '127.0.0.1'),
            'database' => env('DB_OLD_DATABASE'),
            'username' => env('DB_OLD_USERNAME'),
            'password' => env('DB_OLD_PASSWORD'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ],
        */

        // return 'Set old & new database name, user & password in .env & database.php';

        try {
            $agentEmails = [
                'maheen@inoviotech.com',
                'rahma.arshad@inoviotech.com',
                'hanzala@inoviotech.com',
                'moosa.butt@inoviotech.com',
                'areesha@inoviotech.com',
                'saad.taufiq@inoviotech.com',
                'maaz.ahmed1@inoviotech.com',
                'muhammad.abdullah@inoviotech.com',
                'umer@inoviotech.com',
                'myra@inoviotech.com',
                'raees@inoviotech.com',
                'saad@revive-business.com'
            ];

            $agentIds = DB::connection('mysql_old')
            ->table('users')
            ->whereIn('email', $agentEmails)
            ->pluck('id');

            $oldLeads = DB::connection('mysql_old')
            ->table('leads')
            ->whereIn('author_id', $agentIds)
            ->get();

            $counter = 0;
            $assignees[] =  22; //Maaz Ahmed (maaz.ahmed1@inoviotech.com)

            foreach ($oldLeads as $oldLead) {
                $oldUser = DB::connection('mysql_old')
                            ->table('users')
                            ->where('id', $oldLead->author_id)
                            ->first();

                $userNewRecord = User::where('email', $oldUser->email)->first();
                $lead = Lead::where('author_id', $userNewRecord->id)
                                ->where('email', $oldLead->email)
                                ->where('dba_name', $oldLead->dba_name)
                                ->where('name', $oldLead->name)
                                ->where('phone', $oldLead->phone)
                                ->first();

                if(empty($lead)){
                    $newLead = Lead::create([
                        'author_id' => $userNewRecord->id,

                        'source_id' => $oldLead->source_id,
                        'brand_id' => $oldLead->brand_id,
                        'dba_name' => $oldLead->dba_name,
                        'name' => $oldLead->name,
                        'email' => $oldLead->email,
                        'phone' => $oldLead->phone,
                        'address' => $oldLead->address,
                        'description' => $oldLead->description,
                        'created_at' => $oldLead->created_at,
                        'updated_at' => $oldLead->updated_at,
                    ]);

                    $newLead->author_id = $userNewRecord->id;
                    $newLead->save();

                    $newLead->assignees()->sync($assignees);
                    $oldLogEntityStatuses = DB::connection('mysql_old')
                            ->table('log_entity_statuses')
                            ->where('author_id', $oldUser->id)
                            ->where('model_id', $oldLead->id)
                            ->get();
                    foreach($oldLogEntityStatuses as $logEntityStatus){
                        $assignee = DB::connection('mysql_old')
                            ->table('users')
                            ->where('id', $logEntityStatus->assignee_id)
                            ->first();

                        $newAssigneeId = null;
                        if(!empty($assignee)){
                            $newAssigneeId = User::where('email', $assignee->email)->value('id');
                        }

                        $status = DB::connection('mysql_old')
                            ->table('statuses')
                            ->where('id', $logEntityStatus->status_id)
                            ->first();
                        $statusId = null;
                        if(!empty($status)){
                            $statusId = Status::where('name', $status->name)->value('id');
                        }

                        $log = LogEntityStatus::create([
                                'author_id' => $userNewRecord->id,
                                'model_id' => $newLead->id,
                                'model_type' => $logEntityStatus->model_type,
                                'status_id' => $statusId,
                                'assignee_id' => $newAssigneeId,
                                'date' => $logEntityStatus->date,
                                'description' => $logEntityStatus->description,
                                'created_at' => $logEntityStatus->created_at,
                                'updated_at' => $logEntityStatus->updated_at,
                            ]);

                        $log->author_id = $userNewRecord->id;
                        $log->save();

                            // Assigning Lead to multi assignees
                            $lead_assignees = collect($assignees)
                                ->map(fn ($user) => [
                                    'assignee_id' => is_array($user) ? $user['id'] : $user,
                                ])
                                ->toArray();

                            $log->leadAssignees()->createMany($lead_assignees);
                    }

                    $counter++;
                }
            }

            //before inserting leads data
            //leads last id 99 --- inserting success
            //lead_assignees last id 121
            //log_entity_statuses last id 220
            //entity_relationships total records 194

            // DELETE FROM leads
            // WHERE id > 99;

            // Log::info('Data inserted successfully.');
            return 'Total '.$counter.' leads inserted successfully.';
        } catch (Exception $e) {
            throw $e;
        }
    }
    public function deletingData(){
        /* Deleting records from old database current database
        set old & new database in .env & database.php

        # Old database .env
        DB_OLD_CONNECTION=mysql_old
        DB_OLD_HOST=127.0.0.1
        DB_OLD_DATABASE=live_db_revivepay
        DB_OLD_USERNAME=root
        DB_OLD_PASSWORD=

        #current database .env
        DB_CONNECTION=mysql
        DB_HOST=127.0.0.1
        DB_PORT=3306
        DB_DATABASE=fresh_db_revive_pay
        DB_USERNAME=root
        DB_PASSWORD=

        #database.php
        'mysql_old' => [
            'driver' => 'mysql',
            'host' => env('DB_OLD_HOST', '127.0.0.1'),
            'database' => env('DB_OLD_DATABASE'),
            'username' => env('DB_OLD_USERNAME'),
            'password' => env('DB_OLD_PASSWORD'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
        ],
        */

        return 'Set old & new database name, user & password in .env & database.php';

        DB::connection('mysql_old')->beginTransaction();

        try {
            $agentIds = [21, 22, 23, 24, 25, 26];

            // 1️⃣ Get leads of these agents
            $oldLeads = DB::connection('mysql_old')
                ->table('leads')
                ->whereIn('author_id', $agentIds)
                ->pluck('id');

            // 2️⃣ Delete assignees from entity_relationships
            DB::connection('mysql_old')
                ->table('entity_relationships')
                ->where('model_type', 'Lead')
                ->whereIn('model_id', $oldLeads)
                ->delete();

            // 3️⃣ Delete lead status logs if any
            DB::connection('mysql_old')
                ->table('log_entity_statuses')
                ->where('model_type', 'Lead')
                ->whereIn('model_id', $oldLeads)
                ->delete();

            // 4️⃣ Delete leads
            DB::connection('mysql_old')
                ->table('leads')
                ->whereIn('id', $oldLeads)
                ->delete();

            DB::connection('mysql_old')
                ->table('users')
                ->whereIn('id', $agentIds)
                ->update([
                    'deleted_at' => now()
                ]);

            DB::connection('mysql_old')->commit();

            Log::info('Data deleted successfully.');
            return 'Data deleted successfully.';
        } catch (\Exception $e) {
            DB::connection('mysql_old')->rollBack();
            throw $e;
        }
    }
    public function updateCreatedAt(){
        $leads = Lead::get(['id', 'name', 'created_at']);
        $counter = 1;
        foreach($leads as $lead){
            $up = LogEntityStatus::where("model_id", $lead->id)
                            ->where('model_type', 'Lead')
                            ->where('status_id', 14)
                            ->update(['created_at'=>$lead->created_at]);
            if($up){
                $counter++;
            }
        }

        return 'Successfully updated total '.$counter.' records updated';
    }

    public function sendEmails(){
        //----------------------------------------//
        //Customer welcome email template
        $model = User::first();
        $company = 'test';
        $model['email'] = 'test-yya4993w5@srv1.mail-tester.com';

        Mail::to($model->email)
            ->queue(new CustomerWelcomeEmail($model, $company));
            // Log::info("Customer welcome email sent to {$model->email}");

        $user = $model;

        return view('emails.user.customer-welcome', compact('user'));
        //Customer welcome email template

        // Customer credentials email template
        // $model = User::first();
        // $password = Str::random(5);
        // $portalUrl = 'https://front.revivepay.com/';
        // // Mail::to($model->email)
        // //     ->queue(new UserPortalCredentialsMail($model, $password));
        // //     Log::info("Customer credentials sent to {$model->email}");

        //     $user = $model;

        // return view('emails.user.portal-credentials', compact('user', 'portalUrl', 'password'));
        //----------------------------------------//

        //------------Document Rejection Email------------//
        // $model = Attachment::where('id', 1)->first();
        // try {
        //     // 1️⃣ Build portal URL
        //     $customerName = !empty($model->lead) ? $model->lead->name: null;
        //     $reason = 'The uploaded document could not be verified. Please review the document and upload a clear, valid copy.';
        //     // 3️⃣ Render Blade email into HTML
        //     $htmlBody = view('emails.lead.rejected-document', [
        //         'customerName' => $customerName,
        //         'documentTitle' => $model->title ?? 'No Title Found',
        //         'reason' => $reason ?? null,
        //     ])->render();

        //     return $htmlBody;
        // } catch (Exception $e) {
        //     Log::error('Failed sending rejection document email: ' . $e->getMessage());
        // }
        //------------Document Rejection Email------------//

        //Required Document
        // try {
        //     // 1️⃣ Build portal URL
        //     $customerName = !empty($model->lead) ? $model->lead->name: null;
        //     $reason = 'An additional document is required.';
        //     // 3️⃣ Render Blade email into HTML
        //     $htmlBody = view('emails.lead.required-document', [
        //         'customerName' => $customerName,
        //         'documentTitle' => $model->title ?? 'No Title Found',
        //         'reason' => $reason ?? null,
        //     ])->render();

        //     return $htmlBody;
        // } catch (Exception $e) {
        //     Log::error('Failed sending rejection document email: ' . $e->getMessage());
        // }
        //Required Document

        //------------User Credentials------------//
        // $exceptUsers = ['admin@inoviotech.com', 'raees@inoviotech.com', 'abdullah.makki@synexiotechnologies.com', 'muhammad.hani@synexiotechnologies.com', 'farzan.raza@synexiotechnologies.com'];
        // $agentEmails = [
        //     'abdul.sami@inoviotech.com'
        //     // 'maheen@inoviotech.com',
        //     // 'rahma.arshad@inoviotech.com',
        //     // 'hanzala@inoviotech.com',
        //     // 'moosa.butt@inoviotech.com',
        //     // 'areesha@inoviotech.com',
        //     // 'maaz.ahmed1@inoviotech.com',
        //     // 'muhammad.abdullah@inoviotech.com',
        //     // 'umer@inoviotech.com',
        //     // 'myra@inoviotech.com',
        // ];
        // $users = User::whereIn('email', $agentEmails)->get();

        $users = User::where('email', '!=', 'admin@inoviotech.com')->get();
        // $users = User::where('email', 'abdul.sami@inoviotech.com')->get();

        $delay = 0;
        $excelData = [];
        foreach($users as $model){
            $randomPassword = Str::random(5);
            $model->password = Hash::make($randomPassword);
            $model->save();

            // store for excel
            $excelData[] = [
                'name' => $model->name,
                'email' => $model->email,
                'password' => $randomPassword,
            ];

            try {
                Mail::to($model->email)
                ->queue(new CustomerCredentialEmail($model, $randomPassword));

                Log::info('Queued email for: '.$model->email);

                $delay += 2; // stagger jobs

            } catch (\Throwable $e) {
                Log::error('Queue dispatch failed: '.$e->getMessage());
                return 'Queue dispatch failed: '.$e->getMessage();
            }
        }

        // generate excel file
        Excel::store(
            new UsersCredentialsExport($excelData),
            'users_credentials.xlsx',
            'local'
        );


        return 'email sent successfully';
    }

    public function eSignatureTemplate(){
        try {
            // 1. Load template (IMPORTANT)
            $template = ESignTemplate::where('e_sign_template_type_id', 1)->first();
            $model = Lead::where('id', 15)->first();

            //creating contract
            $contractModel = $template->contract()->create([
                                    'lead_id' => $model->id,
                                ]);

            $customerData = User::where('lead_id', $model->id)->first();
            // 2. Build dynamic variables from template's placeholder_fields
            // Each key in placeholder_fields maps to a real value here

            $valueMap = [
                'companyName'    => config('app.company'),
                'businessName'    => $model->dba_name,
                'client_name'    => $customerData->name ?? '',
                'client_phone'    => $customerData->phone ?? '',
                'client_email'   => $customerData->email ?? '',
                'client_address' => $model->address ?? '',
                'agreement_date' => now()->format('d F Y'),
                'offerServices' => $model->offerServices
                ->pluck('service_content')
                ->map(fn ($service) => "• {$service}")
                ->implode("\n"),
            ];

            $templatePlaceholders = $template->placeholder_fields ?? [];

            $variables = collect($templatePlaceholders)
                ->map(fn ($key) => [
                    'api_key' => $key,
                    'value'   => $valueMap[$key] ?? '',
                ])
                ->values()
                ->toArray();

            $leadData = [
                'template_id' => $template->template_id,
                'lead' => [
                    'contract_id' => $contractModel->id,
                    'name'        => $customerData->name ?? '',
                    'email'       => $customerData->email ?? '',
                    'mobile'      => $customerData->phone ?? 'No mobile provided',
                ],
                'agent' => [
                    'name'  => $auth->name ?? 'Unknown name',
                    'email' => $auth->email ?? 'No Email',
                ],
                'variables' => $variables,
            ];

            // {{client_name}}
            dd($valueMap, $templatePlaceholders, $variables);



            // 3. Build the full contract payload and send
            $contractPayload = $this->eSignService->buildContractPayload($leadData);
            $response = $this->eSignService->sendContractToCustomer($contractPayload);

            // 4. Validate response
            if (
                !isset($response['status']) ||
                $response['status'] === 'error'
            ) {
                throw new Exception(
                    $response['data']['error_message'] ?? 'Contract creation failed'
                );
            }

            // 5. Save contract info in DB
            $contractData = $response['data']['data']['contract'] ?? [];

            $contractModel->contract_api_id = $contractData['id'] ?? null;
            $contractModel->signer_fields = $contractData['signers'] ?? null;
            $contractModel->sent_object = json_encode($response) ?? null;
            $contractModel->save();

            if ($contractModel) {
                $contractModel->eSignContractLogs()->create([
                    'status' => $contractData['status'] ?? 'sent',
                    'signed_at' => now(),
                    'expires_at' => null,
                    'sign_page_url' => null,
                    'payload' => json_encode($response),
                ]);
            }

            return $response;

        } catch (Exception $e) {
            throw new Exception("Failed to send eSign contract: " . $e->getMessage());
        }
    }
}
