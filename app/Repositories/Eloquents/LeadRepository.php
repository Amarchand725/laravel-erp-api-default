<?php

namespace App\Repositories\Eloquents;

use App\Models\Dba;
use App\Models\Lead;
use App\Models\Status;
use App\Models\Meeting;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\LeadResource;
use App\Jobs\SendEmailJob;
use App\Models\Attachment;
use App\Models\Equipment;
use App\Models\User;
use App\Traits\HasCustomFilterTrait;
use Illuminate\Database\Eloquent\Model;
use App\Repositories\Contracts\LeadRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\InitiateLeadResource;
use App\Mail\CustomerCredentialEmail;
use App\Mail\CustomerWelcomeEmail;
use App\Models\EquipmentModel;
use App\Models\EquipmentType;
use App\Models\ESignTemplate;
use App\Models\LeadAssignee;
use App\Models\LeadQCLog;
use App\Models\Manufacturer;
use App\Models\Role;
use App\Models\WorkflowRule;
use App\Services\ESignService;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Str;
use Illuminate\Support\Facades\Mail;
use App\Mail\UserPortalCredentialsMail;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ImportBusiness;
use App\Models\OfferService;

class LeadRepository extends BaseRepository implements LeadRepositoryContract
{
    use HasCustomFilterTrait;
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];
    private $eSignService;

    /**
     * Constructor with property promotion
     */
    public function __construct(Lead $model, ESignService $eSignService)
    {
        parent::__construct($model, LeadResource::class);
        $this->eSignService = $eSignService;
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $auth = Auth::user();

        $model = $this->model->make();
        $model->toFill($payload, [
            'assignees', 'status_id', 'dba', 'legal_information',
            'merchant', 'bank_account', 'attachments'
        ]);
        $model->save();

        $importBusiness = ImportBusiness::where('name', $payload['dba_name'])->first();
        if(!empty($importBusiness) && $importBusiness->assignee_id == $auth->id){
            $statusId = Status::where('model', 'ImportBusiness')->where('name', 'Transferred')->value('id');
            $importBusiness->status_id = $statusId;
            $importBusiness->is_lead = 1;
            $importBusiness->save();

            $model->import_business_id = $importBusiness->id; //adding reference id in lead 
        }
            
        $model->save();
            
        $logStatuses['model_id'] = $model->id;
        $logStatuses['status_id'] = $payload['status_id'];
        $logStatuses['date'] = isset($payload['follow_up_date_time']) ? $payload['follow_up_date_time']: null;
        $logStatuses['model_type'] = $model->getMorphClass();

        $log = $model->statusLogs()->firstOrNew();
        $log->toFill($logStatuses);
        $log->save();

        $statusName = Status::where('id', $payload['status_id'])->value('name');
        $assignees = [];
        /**-------------------------------------------------------- */

        $followUps = ['Follow up', 'Follow Up (L)', 'Follow Up (C)'];

        if(in_array($statusName, $followUps)){
            $assignees[] = $auth->id;
            $lead_assignees = prepareLeadAssignees(
                $assignees,
                $model->id, 
                $auth->id
            );
            
            $log->leadAssignees()->createMany($lead_assignees);

            //Assigning assignees to entity
            $model->assignees()->sync([$auth->id]);
        }else{
            $assigneeUserRoles = ['Floor Manager', 'QC Manager'];
            $payload['assignees'] = User::whereHas('roles', function ($query) use($assigneeUserRoles) {
                $query->whereIn('name', $assigneeUserRoles);
            })->pluck('id')->toArray();

            $lead_assignees = prepareLeadAssignees(
                $payload['assignees'],
                $model->id, 
                $auth->id
            );

            $log->leadAssignees()->createMany($lead_assignees);

            //Assigning assignees to entity
            $model->assignees()->sync($payload['assignees']);

            $assigneeIds = $payload['assignees'] ?? [];
            $assignees = User::whereIn('id', array_unique($assigneeIds))->get();

            if (count($assignees)) {
                foreach ($assignees as $user) {
                    $link = rtrim(env('FULL_APP_URL'), '/') . '/leads/' . $model->uuid;
                    $leadName = $model->name ?? 'N/A';

                    $model->notifyUser(
                        $user,
                        'A Lead Assigned',
                        "A lead '{$leadName}' has been created and assigned for further processing.",
                        $link,
                        'lead_assigned'
                    );

                    // OneSignal push
                    if ($user->onesignal_player_id) {
                        sendOneSignal(
                            $user->onesignal_player_id,
                            'A Lead Assigned',
                            "A lead '{$leadName}' has been created and assigned for further processing.",
                            $link
                        );
                    }
                }
            }
        }

        if (isset($payload['follow_up_date_time']) && !empty($payload['follow_up_date_time'])) {
            $followupTime = Carbon::parse($payload['follow_up_date_time']);
            $reminderTime = $followupTime->copy()->subHour();

            $delay = now()->diffInSeconds($reminderTime, false);

            if ($delay > 0) {
                // Get assigned users
                $assigneeIds = $model->assignees()->pluck('id');

                // Filter only users with "closer" role
                $closers = User::whereIn('id', $assigneeIds)->get();

                foreach ($closers as $user) {
                    $to = $user->email;
                    $subject = "Follow-up Reminder";
                    $view = 'emails.followup_reminder';
                    $data = [
                        'user' => $user,
                        'lead' => $model,
                        'followup' => $log
                    ];

                    SendEmailJob::dispatch(
                        $to,
                        $subject,
                        $view,
                        $data
                    )->delay($reminderTime);
                }
            }
        }
        /**-------------------------------------------------------- */

        $payload['dba']['lead_id'] = $model->id;
        $payload['dba']['name'] = $model->dba_name ?? null;
        $payload['dba']['status_id'] = Status::where('model', 'Dba')->where('name', 'under-writing')->value('id') ?? null;

        if (!empty($payload['dba'])) {
            $dba = new Dba();
            $dba->toFill($payload['dba']);
            $dba->save();

            $dba->users()->attach(auth()->id());

            // ✅ MANUAL DBA Logs
            $logStatues['status_id'] = Status::where('model', 'Dba')->where('name', 'under-writing')->value('id') ?? null;
            $logStatues['assignee_id'] = $dba->user->id ?? null;
            $logStatues['model_id'] = $dba->id;
            $logStatues['model_type'] = $dba->getMorphClass();

            $log = $dba->statusLogs()->firstOrNew();
            $log->toFill($logStatues);
            $log->save();
        }

        if (!empty($payload['legal_information']) && isset($dba) && !empty($dba)) {
            $leg = $dba->legalInformation()->firstOrNew();
            $leg->toFill($payload['legal_information']);
            $leg->save();
        }

        if (!empty($payload['merchant']) && isset($dba) && !empty($dba)) {
            $merchant = $dba->merchant()->firstOrNew();
            $merchant->toFill($payload['merchant']);
            $merchant->save();
        }

        if (!empty($payload['bank_account']) && isset($dba) && !empty($dba)) {
            $bank = $dba->bankAccount()->firstOrNew();
            $bank->toFill($payload['bank_account']);
            $bank->save();
        }

        if (!empty($payload['equipment']) && isset($dba) && !empty($dba)) {
            $payload['equipment'] = collect($payload['equipment'])
                ->filter(function ($equipment) {
                    return !empty(array_filter([
                        $equipment['equipment_type_id'] ?? null,
                        $equipment['manufacturer_id'] ?? null,
                        $equipment['equipment_model_id'] ?? null,
                        $equipment['lease_id'] ?? null,
                        $equipment['merchant_service_provider_id'] ?? null,
                    ]));
                })
                ->values()
                ->toArray();

            if (!empty($payload['equipment'])) {
                foreach ($payload['equipment'] as &$equipment) {
                    $ifNotFound = Equipment::where('dba_id', $dba->id)->first();
                    if(empty($ifNotFound)){
                        do {
                            $trackingId = random_int(100000, 999999); // generates a 6-digit number
                        } while (Equipment::where('tracking_id', $trackingId)->exists());

                        $equipment['tracking_id'] = $trackingId;
                    }

                    $equipment['tracking_status_id'] = $equipment['tracking_status_id']
                        ?? Status::where('model', 'Equipment')
                            ->where('name', 'Pending')
                            ->value('id');

                    $equipment['activation_status_id'] = $equipment['activation_status_id']
                        ?? Status::where('model', 'Equipment')
                            ->where('name', 'Not Activated')
                            ->value('id');
                }

                $this->syncHasMany($dba->equipments(), $payload['equipment'], Equipment::class);
            }
        }

        if (!empty($payload['attachments']) && isset($dba) && !empty($dba)) {
            Attachment::whereIn('uuid', $payload['attachments'])
                ->update([
                    'model_id' => $model->id,
                    'model_type' => 'Lead',
                ]);
        }

        if (!empty($payload['off_services']) && !empty($dba)) {
            $services = collect($payload['off_services'])->map(function ($offerService) {
                return [
                    'service_content' => $offerService,
                ];
            })->toArray();

            $model->offerServices()->createMany($services);
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $auth = Auth::user();
        
        $model->toFill($payload, ['assignees', 'status_id']);
        $model->save(); 

        // Status Log
        $logStatuses = [
            'status_id' => $payload['status_id'] ?? $model->status_id,
            'model_id' => $model->id,
            'model_type' => $model->getMorphClass(),
        ];

        $log = $model->statusLogs()->firstOrNew();
        $log->toFill($logStatuses);
        $log->save();

        $statusName = Status::where('id', $payload['status_id'])->value('name');
        $assignees = [];

        $followUps = ['Follow up', 'Follow Up (L)', 'Follow Up (C)'];

        if(isset($payload['initiate_deal']) && $payload['initiate_deal']==true){
        }else{
            if(in_array($statusName, $followUps)){
                $assignees[] = $auth->id;
                $lead_assignees = prepareLeadAssignees(
                    $assignees,
                    $model->id, 
                    $auth->id
                );
                
                $existing = $log->leadAssignees()
                    ->pluck('assignee_id')
                    ->toArray();

                $filtered = array_filter($lead_assignees, function ($item) use ($existing) {
                    return !in_array($item['assignee_id'], $existing);
                });

                $log->leadAssignees()->createMany($filtered);

                //Assigning assignees to entity
                $model->assignees()->sync([$auth->id]);
            }else{
                $assigneeUserRoles = ['Floor Manager', 'QC Manager'];
                $payload['assignees'] = User::whereHas('roles', function ($query) use($assigneeUserRoles) {
                    $query->whereIn('name', $assigneeUserRoles);
                })->pluck('id')->toArray();

                $lead_assignees = prepareLeadAssignees(
                    $payload['assignees'],
                    $model->id, 
                    $auth->id
                );

                $log->leadAssignees()->createMany($lead_assignees);

                //Assigning assignees to entity
                $model->assignees()->sync($payload['assignees']);

                $assigneeIds = $payload['assignees'] ?? [];
                $assignees = User::whereIn('id', array_unique($assigneeIds))->get();

                if (count($assignees)) {
                    foreach ($assignees as $user) {
                        $link = rtrim(env('FULL_APP_URL'), '/') . '/leads/' . $model->uuid;
                        $leadName = $model->name ?? 'N/A';

                        $model->notifyUser(
                            $user,
                            'A Lead Assigned',
                            "A lead '{$leadName}' has been created and assigned for further processing.",
                            $link,
                            'lead_assigned'
                        );

                        // OneSignal push
                        if ($user->onesignal_player_id) {
                            sendOneSignal(
                                $user->onesignal_player_id,
                                'A Lead Assigned',
                                "A lead '{$leadName}' has been created and assigned for further processing.",
                                $link
                            );
                        }
                    }
                }
            }

            if (isset($payload['follow_up_date_time']) && !empty($payload['follow_up_date_time'])) {
                $followupTime = Carbon::parse($payload['follow_up_date_time']);
                $reminderTime = $followupTime->copy()->subHour();

                $delay = now()->diffInSeconds($reminderTime, false);

                if ($delay > 0) {
                    // Get assigned users
                    $assigneeIds = $model->assignees()->pluck('id');

                    // Filter only users with "closer" role
                    $closers = User::whereIn('id', $assigneeIds)->get();

                    foreach ($closers as $user) {
                        $to = $user->email;
                        $subject = "Follow-up Reminder";
                        $view = 'emails.followup_reminder';
                        $data = [
                            'user' => $user,
                            'lead' => $model,
                            'followup' => $log
                        ];

                        SendEmailJob::dispatch(
                            $to,
                            $subject,
                            $view,
                            $data
                        )->delay($reminderTime);
                    }
                }
            }
        }

        $payload['dba']['lead_id'] = $model->id;
        $payload['dba']['name'] = $model->dba_name ?? null;
        $payload['dba']['status_id'] = Status::where('model', 'Dba')->where('name', 'under-writing')->value('id') ?? null;

        if (isset($payload['dba']) && !empty($payload['dba'])) {
            // $dba = new Dba();
            $dba = $model->dba()->firstOrNew();;
            $dba->toFill($payload['dba']);
            $dba->save();

            if (!$dba->users()->where('user_id', $auth->id)->exists()) {
                $dba->users()->attach($auth->id);
            }

            // ✅ MANUAL DBA Logs
            $logStatues['status_id'] = Status::where('model', 'Dba')->where('name', 'under-writing')->value('id') ?? null;
            $logStatues['assignee_id'] = $dba->user->id ?? null;
            $logStatues['model_id'] = $dba->id;
            $logStatues['model_type'] = $dba->getMorphClass();

            $log = $dba->statusLogs()->firstOrNew();
            $log->toFill($logStatues);
            $log->save();
        }

        if (!empty($payload['legal_information'] ?? null) && $dba) {
            $leg = $dba->legalInformation()->firstOrNew([]);

            $leg->fill($payload['legal_information']);
            $leg->save();
        }

        if (isset($payload['merchant']) && !empty($payload['merchant']) && isset($dba) && !empty($dba)) {
            $merchant = $dba->merchant()->firstOrNew([]);
            $merchant->toFill($payload['merchant']);
            $merchant->save();
        }

        if (isset($payload['bank_account']) && !empty($payload['bank_account']) && isset($dba) && !empty($dba)) {
            $bank = $dba->bankAccount()->firstOrNew();
            $bank->toFill($payload['bank_account']);
            $bank->save();
        }

        if (isset($payload['equipment']) && !empty($payload['equipment']) && isset($dba) && !empty($dba)) {
            $payload['equipment'] = collect($payload['equipment'])
                ->filter(function ($equipment) {
                    return !empty(array_filter([
                        $equipment['equipment_type_id'] ?? null,
                        $equipment['manufacturer_id'] ?? null,
                        $equipment['equipment_model_id'] ?? null,
                        $equipment['lease_id'] ?? null,
                        $equipment['merchant_service_provider_id'] ?? null,
                    ]));
                })
                ->values()
                ->toArray();
            
            if (!empty($payload['equipment'])) {
                foreach ($payload['equipment'] as &$equipment) {
                    $ifNotFound = Equipment::where('dba_id', $dba->id)->first();
                    if(empty($ifNotFound)){
                        do {
                            $trackingId = random_int(100000, 999999); // generates a 6-digit number
                        } while (Equipment::where('tracking_id', $trackingId)->exists());

                        $equipment['tracking_id'] = $trackingId;
                    }

                    $equipment['tracking_status_id'] = $equipment['tracking_status_id']
                        ?? Status::where('model', 'Equipment')
                            ->where('name', 'Pending')
                            ->value('id');

                    $equipment['activation_status_id'] = $equipment['activation_status_id']
                        ?? Status::where('model', 'Equipment')
                            ->where('name', 'Not Activated')
                            ->value('id');
                }
                
                $this->syncHasMany($dba->equipments(), $payload['equipment'], Equipment::class);
            }
        }
        
        
        if (!empty($payload['offer_services']) && !empty($dba)) {
            $existingIds = [];

            foreach ($payload['offer_services'] as $service) {
                $offer = $model->offerServices()->updateOrCreate(
                    [
                        'id' => $service['id'] ?? null,
                    ],
                    [
                        'service_content' => $service['service_content'],
                    ]
                );

                $existingIds[] = $offer->id;
            }

            $model->offerServices()
                ->whereNotIn('id', $existingIds)
                ->delete();
        }

        $resourceClass = isset($payload['initiate_deal']) && $payload['initiate_deal'] == 1
                        ? InitiateLeadResource::class
                        : $this->resource;

        return $resourceClass && $isResource
            ? $resourceClass::make($model)
            : $model;
    }

    public function syncHasMany($relation, $items, $relatedModelClass)
    {
        // Map UUID → ID for existing related records
        $existing = $relation->get()->pluck('id')->toArray();
        
        $processedUuids = [];

        foreach ($items as $item) {
            $id = $item['id'] ?? null;
            unset($item['id']); // we never update UUID
            
            if ($id && in_array($id, $existing)) {
                // ✅ Existing record — update
                $relationModel = $relatedModelClass::find($id);

                if ($relationModel) {
                    $relationModel->fill($item);
                    $relationModel->save();

                    $processedUuids[] = $id;
                }
            } else {
                // ✅ New record — create
                $relationModel = $relation->updateOrCreate($item);
                $processedUuids[] = $relationModel->id;
            }

            // ✅ MANUAL Equipment Logs
            if($relatedModelClass == 'App\Models\Equipment'){
                $statusId = Status::where('model', 'Equipment')
                            ->where('name', 'Pending')
                            ->value('id'); // returns id directly

                $equipmentLogData = [
                    'author_id' => auth()->id(),
                    'equipment_id' => $relationModel->id,
                    'status_id' => $statusId,
                    'note' => null,
                ];
                
                // Create a new EquipmentLog every time
                $relationModel->equipmentLogs()->create($equipmentLogData);
            }
        }

        $relation->whereNotIn('id', $processedUuids)->delete();
    }

    /**
     * =====================================================================
     *  FIXED VERSION â€” updateStatus()
     * =====================================================================
     *
     *  Har change ke saath inline comment hai:  // [FIX n]
     *
     *  ZAROORI â€” is code ko use karne se pehle 2 cheezen kar lein:
     *
     *  1) config/app.php me ye line add karein:
     *         'full_app_url' => env('FULL_APP_URL'),
     *     (warna config:cache ke baad env() null return karta hai)
     *
     *  2) Neeche do private helper methods (notifyAssignees, appUrl)
     *     usi class me paste karein jahan updateStatus() hai.
     *
     * =====================================================================
     */

    public function updateStatus(Model $model, array $payload, bool $isResource = true)
    {
        $auth = Auth::user();

        // [FIX 1] status_id missing ho to "Undefined array key" ke bajaye saaf return
        if (empty($payload['status_id'])) {
            Log::warning('updateStatus called without status_id', ['model_id' => $model->id]);
            return $this->resource && $isResource ? $this->resource::make($model) : $model;
        }

        $status = Status::find($payload['status_id']);   // [FIX 2] where()->first() ki jagah find()

        if (!$status) {
            return $this->resource && $isResource ? $this->resource::make($model) : $model;
        }

        $statusName = $status->name ?? '';
        Log::info('StatusName: ' . $statusName);

        /* =================================================================
        |  BRANCH A â€” QC user
        * ================================================================= */
        if ($auth->hasPermissionTo('lead-qc-status')) {

            $leadCurrentStatusId = $model->lastStatusLog->status_id ?? null;

            $leadQCLog                   = LeadQCLog::make();
            $leadQCLog->lead_id          = $model->id;
            $leadQCLog->actual_status_id = $leadCurrentStatusId;
            $leadQCLog->status_id        = $status->id;
            $leadQCLog->date_time        = $payload['date'] ?? null;         // [FIX 3] null-safe
            $leadQCLog->reason           = $payload['description'] ?? null;  // [FIX 3] null-safe
            $leadQCLog->save();

            $statusValue = ($statusName === 'QC Declined') ? 'declined' : 'approved';

            // [FIX 4] author_id null ho to pura query hi skip
            if (!empty($model->author_id)) {
                $assigneeUsers = User::where('id', $model->author_id)->get();

                $this->notifyAssignees(
                    $model,
                    $assigneeUsers,
                    'Lead ' . $statusValue,
                    "Your Lead '" . ($model->name ?? 'N/A') . "' has been " . $statusValue . ".",
                    $this->appUrl('/leads/' . $model->uuid),
                    'lead_' . $statusValue
                );
            }

            return $this->resource && $isResource ? $this->resource::make($model) : $model;
        }

        /* =================================================================
        |  BRANCH B â€” Non-QC user
        * ================================================================= */

        $assignees    = [];
        $logStatuses  = [];   // [FIX 5] explicit init (pehle undefined variable tha)

        if (!empty($payload['assignees'])) {
            $assignees = $payload['assignees'];
        } else {
            $currentUser   = $auth;
            $currentRoleId = $currentUser->roles()->first()?->id;

            $workflows = WorkflowRule::where('role_id', $currentRoleId)
                ->where('status_id', $payload['status_id'])
                ->get();
            
            $assigneeId = null;
            if ($workflows->count() > 0) {
                foreach ($workflows as $workflow) {
                    if(!empty($workflow->assignment_type) && $workflow->assignment_type=='previous_assignee'){
                        /*
                        |--------------------------------------------------------------------------
                        | Role groups for returning the lead
                        |--------------------------------------------------------------------------
                        */

                        $roleGroups = [

                            'Hold IUW' => [
                                'Account Manager',
                                'Senior Account Manager',
                            ],

                            'Resolved (MSP)' => [
                                'Ops',
                                'Ops Manager',
                            ],
                            'Resolved (Lease)' => [
                                'Ops',
                                'Ops Manager',
                            ],
                            'Resolved (Equipment)' => [
                                'Ops',
                                'Ops Manager',
                            ],

                            'Resolved IUW' => [
                                'QA / IUW',
                                'QA Manager',
                            ],

                            'Declined (MSP)' => [
                                'Account Manager',
                                'Senior Account Manager',
                            ],
                            'Declined (Lease)' => [
                                'Account Manager',
                                'Senior Account Manager',
                            ],
                            'Declined (Equipment)' => [
                                'Account Manager',
                                'Senior Account Manager',
                            ],

                            'Hold (MSP)' => [
                                'Account Manager',
                                'Senior Account Manager',
                            ],
                            'Hold (Lease)' => [
                                'Account Manager',
                                'Senior Account Manager',
                            ],
                            'Hold (Equipment)' => [
                                'Account Manager',
                                'Senior Account Manager',
                            ],
                            'Equipment shipped' => [
                                'Account Manager',
                                'Senior Account Manager',
                            ],

                            'Equipment not activated' => [
                                'CSR (Support)',
                                'CSR Manager',
                            ],
                            'MSP Issue' => [
                                'CSR (Support)',
                                'CSR Manager',
                            ],
                            'Equipment not shipped' => [
                                'CSR (Support)',
                                'CSR Manager',
                            ],
                        ];

                        /*
                        |--------------------------------------------------------------------------
                        | Check if this status has a specific role group
                        |--------------------------------------------------------------------------
                        */

                        if (isset($roleGroups[$statusName])) {

                            $roleIds = Role::whereIn(
                                'name',
                                $roleGroups[$statusName]
                            )->pluck('id');
                           
                            $latestAssignment = LeadAssignee::query()
                                ->where('lead_id', $model->id)
                                ->whereIn('role_id', $roleIds)
                                ->orderByDesc('id')
                                ->first();

                            $assigneeId = $latestAssignment?->assignee_id;
                        }
                        else {

                            /*
                            |--------------------------------------------------------------------------
                            | Normal previous assignee
                            |--------------------------------------------------------------------------
                            */

                            $assigneeId = LeadAssignee::where(
                                'lead_id',
                                $model->id
                            )
                                ->latest('id')
                                ->value('assignee_id');
                        }
                    }else{
                        // [FIX 6] Role::where(...)?->first() galat tha â€” ?-> Builder par bekaar hai
                        $role = Role::find($workflow->assign_to_role_id);
                        
                        if (empty($role)) {
                            $assignees[] = $auth->id;
                            continue;
                        }

                        if ($role->name === 'Lead Gen') {
                            $assigneeId = $model->author_id;
                        } else {
                            $nextRoleId = $workflow->assign_to_role_id;

                            $assigneeId = LeadAssignee::where('lead_id', $model->id)
                                ->where('role_id', $nextRoleId)
                                ->latest('id')
                                ->value('assignee_id');

                            if (empty($assigneeId)) {
                                $assigneeId = User::whereHas('roles', function ($q) use ($nextRoleId) {
                                    $q->where('id', $nextRoleId);
                                })->value('id');
                            }
                        }
                    }

                    /* -------------------------------------------------------------
                    | [FIX 7]  ***YE HAI ASLI CRASH FIX***
                    |
                    | Pehle: $assignees[] = $assigneeId;  â€” null bhi push ho jata tha.
                    | Baad me null array key banta tha -> PHP use "" me cast karta
                    | tha -> Collection.php:1972 par "Undefined array key ''".
                    |
                    | Ab: null ho to warning log karke $auth->id fallback lagta hai.
                    * ------------------------------------------------------------- */
                    if (!empty($assigneeId)) {
                        $assignees[] = $assigneeId;
                    } else {
                        Log::warning('No assignee resolved for workflow rule', [
                            'lead_id'      => $model->id,
                            'workflow_id'  => $workflow->id,
                            'role_name'    => $role->name,
                            'next_role_id' => $workflow->assign_to_role_id,
                        ]);

                        $assignees[] = $auth->id;   // business fallback â€” apni marzi se badlein
                    }
                }
            } else {
                $assignees = array_merge(
                    $assignees,
                    $model->assignees->pluck('id')->toArray()
                );
            }
        }

        // [FIX 8] Sanitize: null / "" / 0 / duplicates sab hata do, keys re-index
        $assignees = array_values(array_unique(array_filter($assignees)));

        Log::info('Resolved assignees', ['assignees' => $assignees]);

        /* -----------------------------------------------------------------
        |  Status === meeting
        * ----------------------------------------------------------------- */
        if ($statusName === 'meeting') {

            // [FIX 9] empty assignees par meeting banane ka koi matlab nahi
            if (empty($assignees)) {
                throw new Exception('No assignee could be resolved for this meeting.');
            }

            $serverTz = $payload['time_zone'] ?? config('app.timezone');

            $payload['start_date_time'] = Carbon::parse($payload['start_date_time'])->setTimezone($serverTz);
            $payload['end_date_time']   = Carbon::parse($payload['end_date_time'])->setTimezone($serverTz);

            $conflict = Meeting::whereHas('attendees', function ($q) use ($assignees) {
                    $q->whereIn('user_id', $assignees);
                })
                ->where(function ($q) use ($payload) {
                    $q->where('start_date_time', '<', $payload['end_date_time'])
                    ->where('end_date_time', '>', $payload['start_date_time']);
                })
                ->exists();

            if ($conflict) {
                throw new Exception('Attendee already has a meeting scheduled during this time.');
            }

            $meetingPayload              = $payload;
            $meetingPayload['status_id'] = Status::where('model', 'Meeting')
                ->where('name', 'Upcoming')
                ->value('id');

            $meeting = $model->meetings()->make();
            $meeting->toFill($meetingPayload, ['assignees']);
            $meeting->save();

            $meeting->attendees()->syncWithoutDetaching($assignees);

            if ($meeting->attendees()->exists()) {
                handleGoogleBooking($meeting, $payload);
            }

            /* -------------------------------------------------------------
            | [FIX 10] DB::commit() ab guard ke saath.
            |
            | Agar koi active transaction na ho to Laravel 9+ me DB::commit()
            | khud exception throw karta hai. Behtar ye hai ke pura method
            | DB::transaction(function () { ... }) me wrap ho aur ye line
            | bilkul hata di jaye â€” filhaal safe guard laga diya hai.
            * ------------------------------------------------------------- */
            if (DB::transactionLevel() > 0) {
                DB::commit();
            }

            $model->assignees()->syncWithoutDetaching($assignees);

            /* -------------------------------------------------------------
            | [FIX 11] Pehle yahan  $assignees = $model->assignees;  tha â€”
            | yani $assignees ek Collection of User MODELS ban jata tha.
            | Neeche method ke akhir me wahi $assignees dobara
            | prepareLeadAssignees() aur sync() ko jata tha => IDs ki jagah
            | model objects. Ab notification ke liye alag variable hai aur
            | $assignees IDs hi rehte hain.
            * ------------------------------------------------------------- */
            $model->load('assignees');
            $notifyUsers = $model->assignees;
            $assignees   = $notifyUsers->pluck('id')->filter()->unique()->values()->toArray();

            $this->notifyAssignees(
                $model,
                $notifyUsers,
                'Meeting Scheduled',
                "Your meeting for '" . ($model->name ?? 'N/A') . "' lead has been scheduled.",
                $this->appUrl('/meetings/' . $model->uuid),
                'meeting_scheduled'
            );

        } else {

            // [FIX 12] whereIn([]) se bachao
            if (!empty($assignees)) {
                $assigneeUsers = User::whereIn('id', $assignees)->get();

                $this->notifyAssignees(
                    $model,
                    $assigneeUsers,
                    'Lead Status Updated',
                    "Assigned Lead '" . ($model->name ?? 'N/A') . "' status has been updated.",
                    $this->appUrl('/leads/' . $model->uuid),
                    'lead_status_updated'
                );
            }
        }

        /* -----------------------------------------------------------------
        |  Status log
        * ----------------------------------------------------------------- */
        $logStatuses['date']        = $payload['date'] ?? null;
        $logStatuses['description'] = $payload['description'] ?? null;
        $logStatuses['status_id']   = $payload['status_id'];
        $logStatuses['model_id']    = $model->id;
        $logStatuses['model_type']  = $model->getMorphClass();

        $log = $model->statusLogs()->make();
        $log->toFill($logStatuses);
        $log->save();

        /* -----------------------------------------------------------------
        |  Equipment
        * ----------------------------------------------------------------- */
        if (!empty($model->dba) && !empty($model->dba->id)) {

            $query = Equipment::where('dba_id', $model->dba->id);

            if (!empty($payload['equipment_model_id'])) {
                $query->where('equipment_model_id', $payload['equipment_model_id']);
            } elseif (!empty($payload['lease_id'])) {
                $query->where('lease_id', $payload['lease_id']);
            } elseif (!empty($payload['merchant_service_provider_id'])) {
                $query->where('merchant_service_provider_id', $payload['merchant_service_provider_id']);
            }

            $equipment = $query->first();

            if (empty($equipment)) {
                Equipment::create([
                    'dba_id'                       => $model->dba->id,
                    'equipment_model_id'           => $payload['equipment_model_id'] ?? null,
                    'lease_id'                     => $payload['lease_id'] ?? null,
                    'merchant_service_provider_id' => $payload['merchant_service_provider_id'] ?? null,
                ]);
            } else {
                // [FIX 13] redundant elseif(!empty($equipment)) hata diya
                $equipment->update([
                    'equipment_model_id'           => $payload['equipment_model_id'] ?? $equipment->equipment_model_id,
                    'lease_id'                     => $payload['lease_id'] ?? $equipment->lease_id,
                    'merchant_service_provider_id' => $payload['merchant_service_provider_id'] ?? $equipment->merchant_service_provider_id,
                ]);
            }
        }

        /* -----------------------------------------------------------------
        |  Assignee persistence
        * ----------------------------------------------------------------- */
        $followUps = ['Follow up', 'Follow Up (L)', 'Follow Up (C)'];

        /* -------------------------------------------------------------
        | [FIX 14] *** OPERATOR PRECEDENCE BUG ***
        |
        | Purani line:
        |   $auth && $auth->hasPermissionTo('lead-create') && $statusName=='New Lead' || $statusName=='Live Transfer'
        |
        | PHP me && ki precedence || se zyada hai, is liye ye actually
        | aise parse hota tha:
        |   ($auth && perm && $statusName=='New Lead') || ($statusName=='Live Transfer')
        |
        | Natija: 'Live Transfer' par permission check BYPASS ho raha tha.
        | Ab in_array() ke saath intent clear hai.
        * ------------------------------------------------------------- */
        $isLeadCreateStatus = $auth
            && $auth->hasPermissionTo('lead-create')
            && in_array($statusName, ['New Lead', 'Live Transfer'], true);

        if (in_array($statusName, $followUps, true)) {

            $assignees[] = $auth->id;
            $assignees   = array_values(array_unique(array_filter($assignees)));   // [FIX 15]

            if (!empty($assignees)) {
                $log->leadAssignees()->createMany(
                    prepareLeadAssignees($assignees, $model->id, $auth->id)
                );
            }

            $model->assignees()->sync([$auth->id]);

        } elseif ($isLeadCreateStatus) {

            $assigneeUserRoles = ['Floor Manager', 'QC Manager'];

            $assigneeIds = User::whereHas('roles', function ($query) use ($assigneeUserRoles) {
                    $query->whereIn('name', $assigneeUserRoles);
                })
                ->pluck('id')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            $payload['assignees'] = $assigneeIds;

            // [FIX 16] empty par createMany/sync dono skip â€” warna sync([]) saare
            // existing assignees chup-chaap DETACH kar deta hai
            if (!empty($assigneeIds)) {

                $log->leadAssignees()->createMany(
                    prepareLeadAssignees($assigneeIds, $model->id, $auth->id)
                );

                $model->assignees()->sync($assigneeIds);

                $this->notifyAssignees(
                    $model,
                    User::whereIn('id', $assigneeIds)->get(),
                    'A Lead Assigned',
                    "A lead '" . ($model->name ?? 'N/A') . "' has been created and assigned for further processing.",
                    $this->appUrl('/leads/' . $model->uuid),
                    'lead_assigned'
                );
            } else {
                Log::warning('No Floor Manager / QC Manager found to assign lead', [
                    'lead_id' => $model->id,
                ]);
            }

        } else {

            // [FIX 17] Yahi wo jagah thi jahan crash aa raha tha.
            // Ab guard hai: empty array par sync() nahi chalega.
            if (!empty($assignees)) {

                $log->leadAssignees()->createMany(
                    prepareLeadAssignees($assignees, $model->id, $auth->id)
                );

                $model->assignees()->sync($assignees);

            } else {
                Log::warning('Skipping assignee sync â€” empty assignee list', [
                    'lead_id'   => $model->id,
                    'status_id' => $payload['status_id'],
                ]);
            }
        }

        /* -----------------------------------------------------------------
        |  Follow-up reminder email
        * ----------------------------------------------------------------- */
        if ($statusName === 'Follow up' && !empty($payload['date'])) {

            $followupTime = Carbon::parse($payload['date']);
            $reminderTime = $followupTime->copy()->subHour();
            $delay        = now()->diffInSeconds($reminderTime, false);

            if ($delay > 0) {

                $assigneeIds = $model->assignees()->pluck('users.id');   // [FIX 18] qualified column

                $closers = User::whereIn('id', $assigneeIds)
                    ->role('closer')
                    ->get();

                foreach ($closers as $user) {

                    if (empty($user->email)) {   // [FIX 19] email null par job fail hoti thi
                        continue;
                    }

                    SendEmailJob::dispatch(
                        $user->email,
                        'Follow-up Reminder',
                        'emails.followup_reminder',
                        [
                            'user'     => $user,
                            'lead'     => $model,
                            'followup' => $log,
                        ]
                    )->delay($reminderTime);
                }
            }
        }

        /* -----------------------------------------------------------------
        |  Submitted â€” customer register + eSign contract
        * ----------------------------------------------------------------- */
        if ($statusName === 'Submitted') {

            $customerData = Customer::where('email', $model->email)->first();

            if (!$customerData) {
                $customerData = $this->storeCustomer($model);
            }

            if (!empty($customerData)) {
                try {
                    $template = ESignTemplate::where('e_sign_template_type_id', 1)->first();

                    // [FIX 20] template null hone par "Call to a member function on null" fatal
                    if (!$template) {
                        throw new Exception('eSign template (type 1) not found.');
                    }

                    $contractModel = $template->contract()->create([
                        'lead_id' => $model->id,
                    ]);

                    $valueMap = [
                        'companyName'    => config('app.company'),
                        'businessName'   => config('app.company'),
                        'client_name'    => $customerData->name ?? '',
                        'client_email'   => $customerData->email ?? '',
                        'client_address' => $customerData->address ?? '',
                        'agreement_date' => now()->format('d F Y'),
                        'offerServices'  => $model->offerServices
                            ->pluck('service_content')
                            ->implode("\n"),
                    ];

                    $variables = collect($template->placeholder_fields ?? [])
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

                    $contractPayload = $this->eSignService->buildContractPayload($leadData);
                    $response        = $this->eSignService->sendContractToCustomer($contractPayload);

                    if (!isset($response['status']) || $response['status'] === 'error') {
                        throw new Exception(
                            $response['data']['error_message'] ?? 'Contract creation failed'
                        );
                    }

                    $contractData = $response['data']['data']['contract'] ?? [];

                    $contractModel->contract_api_id = $contractData['id'] ?? null;
                    $contractModel->signer_fields   = $contractData['signers'] ?? null;
                    $contractModel->sent_object     = json_encode($response);
                    $contractModel->save();

                    $contractModel->eSignContractLogs()->create([
                        'status'        => $contractData['status'] ?? 'sent',
                        'signed_at'     => now(),
                        'expires_at'    => null,
                        'sign_page_url' => null,
                        'payload'       => json_encode($response),
                    ]);

                    return $response;

                } catch (Exception $e) {
                    Log::error('eSign contract failed', [
                        'lead_id' => $model->id,
                        'error'   => $e->getMessage(),
                    ]);

                    throw new Exception('Failed to send eSign contract: ' . $e->getMessage());
                }
            }
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }


    /* =====================================================================
    |  HELPER 1 â€” notification loop
    |
    |  [FIX 21] Ye code 4 jagah copy-paste tha. Ek jagah par galti se
    |  sendOneSignal($user->id, ...) likha hua tha â€” player_id ki jagah
    |  user id. Us branch ki push notifications SILENTLY fail ho rahi
    |  thin. Ab single helper hai to wo bug dobara nahi aa sakta.
    * ===================================================================== */
    private function notifyAssignees(
        $model,
        $users,
        string $title,
        string $body,
        string $link,
        string $type
    ): void {
        if (empty($users) || count($users) === 0) {
            return;
        }

        foreach ($users as $user) {

            if (empty($user)) {
                continue;
            }

            $model->notifyUser($user, $title, $body, $link, $type);

            if (!empty($user->onesignal_player_id)) {
                sendOneSignal($user->onesignal_player_id, $title, $body, $link);
            }
        }
    }


    /* =====================================================================
    |  HELPER 2 â€” app URL
    |
    |  [FIX 22] env('FULL_APP_URL') 4 jagah runtime par call ho raha tha.
    |  `php artisan config:cache` ke baad env() production par NULL deta
    |  hai â€” notification links toot jaate. Ab config() se aata hai.
    |
    |  config/app.php me add karein:
    |      'full_app_url' => env('FULL_APP_URL'),
    * ===================================================================== */
    private function appUrl(string $path): string
    {
        $base = config('app.full_app_url') ?? config('app.url');

        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }

    public function storeCustomer(Lead $lead)
    {
        $plainPassword = Str::random(10);
        $status_id = Status::where('model', 'Customer')
                            ->where('name', 'active')
                            ->value('id');

        $model = new Customer();
        $model->status_id = $status_id;
        $model->lead_id = $lead->id;
        $model->name = $lead->name;
        $model->username = Str::slug($lead->name) . '-' . uniqid();
        $model->email = $lead->email;
        $model->phone = $lead->phone ?? null;
        $model->password = Hash::make($plainPassword);
        $model->save();
        
        $model->syncRoles(['Customer']);

        $company = Company::where('name', config('app.company'))->first();

        // if (!empty($model->email)) {
        //     // Welcome email
        //     Mail::to($model->email)
        //         ->queue(new CustomerWelcomeEmail($model, $company));
        //     Log::info("Customer welcome email queued for {$model->email}");

        //     // Credentials email
        //     Mail::to($model->email)
        //         ->queue(new CustomerCredentialEmail($model, $plainPassword));
        //     Log::info("Customer credentials email queued for {$model->email}");
        // }
        if (!empty($model->email)) {
            try {
                Mail::to($model->email)
                    ->queue(new CustomerWelcomeEmail($model, $company));

                Log::info("Customer welcome email queued for {$model->email}");

                Mail::to($model->email)
                    ->queue(new CustomerCredentialEmail($model, $plainPassword));

                Log::info("Customer credentials email queued for {$model->email}");

            } catch (\Throwable $e) {
                Log::warning('Failed to queue customer emails', [
                    'email' => $model->email,
                    'error' => $e->getMessage(),
                ]);

                // Don't throw the exception.
                // Let the rest of the code continue.
            }
        }

        return $model;
    }

    public function customerFormDataModel(Model $model, array $payload, bool $isResource = true){
        $model->toFill($payload['lead'], [
            'dba', 'legal_information', 'merchant', 'bank_account', 'equipment', 'attachments'
        ]);
        $model->save();

        $payload['dba']['lead_id'] = $model->id;
        $payload['dba']['status_id'] = Status::where('model', 'Dba')->where('name', 'pending')->value('id') ?? null;
        if (!empty($payload['dba'])) {
            $dba = $model->dba()->firstOrNew();
            $dba->toFill($payload['dba']);
            $dba->save();

            $dba->users()->attach(auth()->id());

            // ✅ MANUAL DBA Logs
            $logStatues['status_id'] = Status::where('model', 'Dba')->where('name', 'pending')->value('id') ?? null;
            $logStatues['assignee_id'] = $dba->user->id ?? null;
            $logStatues['model_id'] = $dba->id;
            $logStatues['model_type'] = $dba->getMorphClass();

            $log = $dba->statusLogs()->firstOrNew();
            $log->toFill($logStatues);
            $log->save();
        }

        if (!empty($payload['legal_information']) && isset($dba) && !empty($dba)) {
            $leg = $dba->legalInformation()->firstOrNew();
            $leg->toFill($payload['legal_information']);
            $leg->save();
        }

        if (!empty($payload['merchant']) && isset($dba) && !empty($dba)) {
            $merchant = $dba->merchant()->firstOrNew();
            $merchant->toFill($payload['merchant']);
            $merchant->save();
        }

        if (!empty($payload['bank_account']) && isset($dba) && !empty($dba)) {
            $bank = $dba->bankAccount()->firstOrNew();
            $bank->toFill($payload['bank_account']);
            $bank->save();
        }

        if (!empty($payload['equipment']) && isset($dba) && !empty($dba)) {
            $equipmentData = $payload['equipment'];

            $equipmentModel = Equipment::where('dba_id', $dba->id)->first();

            if (empty($equipmentModel)) {
                do {
                    $trackingId = random_int(100000, 999999);
                } while (Equipment::where('tracking_id', $trackingId)->exists());

                $equipmentData['tracking_id'] = $trackingId;
            }

            $equipmentData['tracking_status_id'] = $equipment['tracking_status_id']
                    ?? Status::where('model', 'Equipment')
                        ->where('name', 'Pending')
                        ->value('id');

            $equipmentData['activation_status_id'] = $equipment['activation_status_id']
                ?? Status::where('model', 'Equipment')
                    ->where('name', 'Not Activated')
                    ->value('id');

            if(isset($equipmentData['equipment_type_id']) && !empty($equipmentData['equipment_type_id'])){
                $equipmentData['equipment_type_id'] = EquipmentType::where('uuid', $equipmentData['equipment_type_id'])->value('id');
            }
            if(isset($equipmentData['manufacturer_id']) && !empty($equipmentData['manufacturer_id'])){
                $equipmentData['manufacturer_id'] = Manufacturer::where('uuid', $equipmentData['manufacturer_id'])->value('id');
            }
            if(isset($equipmentData['equipment_model_id']) && !empty($equipmentData['equipment_model_id'])){
                $equipmentData['equipment_model_id'] = EquipmentModel::where('uuid', $equipmentData['equipment_model_id'])->value('id');
            }

            $merchant = $dba->equipments()->firstOrNew();
            $merchant->toFill($equipmentData);
            $merchant->save();
        }

        return $this->resource && $isResource
            ? $this->resource::make($model)
            : $model;
    }

    /**
     * Get search callback for Lead model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('dba_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        $auth  = Auth::user();
        $roles = $auth->getRoleNames()->toArray();

        $morphType = (new Lead)->getMorphClass();

        /*
        |--------------------------------------------------------------------------
        | Request Filters
        |--------------------------------------------------------------------------
        */

        $statusIdUuid = request('status_id');

        $assigneeId = request('assignee');
        $createdBy  = request('created_by');

        $withDba = request('with_dba', 0);

        $dateFrom = request('date_from');
        $dateTo   = request('date_to');

        $noActivitySinceDays = request('no_activity_since_days');

        /*
        |--------------------------------------------------------------------------
        | All Status
        |--------------------------------------------------------------------------
        |
        | status_id is the UUID sent by frontend.
        | Empty status_id means ALL.
        |--------------------------------------------------------------------------
        */

        $isAllStatus = empty($statusIdUuid);

        /*
        |--------------------------------------------------------------------------
        | Determine Workflow Role
        |--------------------------------------------------------------------------
        |
        | The role is determined from dashboard_counters.
        | We DO NOT use $auth->roles->first().
        |--------------------------------------------------------------------------
        */

        $workflowRoleName = collect(
            config('dashboard_counters')
        )
            ->keys()
            ->first(
                fn ($roleName) => $auth->hasRole($roleName)
            );

        $roleId = $workflowRoleName
            ? \Spatie\Permission\Models\Role::where(
                'name',
                $workflowRoleName
            )->value('id')
            : null;

        /*
        |--------------------------------------------------------------------------
        | Resolve Requested Status UUID
        |--------------------------------------------------------------------------
        |
        | status_id from frontend = status UUID.
        |
        | We convert it to the real statuses.id.
        |--------------------------------------------------------------------------
        */

        $requestedStatusId = null;

        if (!$isAllStatus) {
            $requestedStatusId = Status::where(
                'model',
                'Lead'
            )
                ->where(
                    'uuid',
                    $statusIdUuid
                )
                ->value('id');
            
            /*
            |--------------------------------------------------------------------------
            | Invalid UUID
            |--------------------------------------------------------------------------
            */
            
            if (!$requestedStatusId) {

                $query->whereRaw('1 = 0');

                return $query;
            }
        }
        
        /*
        |--------------------------------------------------------------------------
        | Latest Lead Status
        |--------------------------------------------------------------------------
        */

        $latestStatusSub = DB::table(
            'log_entity_statuses as les1'
        )
            ->select([
                'les1.model_id',
                'les1.status_id',
                'les1.created_at',
            ])
            ->where(
                'les1.model_type',
                $morphType
            )
            ->whereRaw(
                '
                les1.id = (
                    SELECT les2.id
                    FROM log_entity_statuses les2
                    WHERE les2.model_type = ?
                    AND les2.model_id = les1.model_id
                    ORDER BY les2.created_at DESC, les2.id DESC
                    LIMIT 1
                )
                ',
                [$morphType]
            );
        
        $query->joinSub(
            $latestStatusSub,
            'latest_status',
            function ($join) {

                $join->on(
                    'latest_status.model_id',
                    '=',
                    'leads.id'
                );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Latest QC Status
        |--------------------------------------------------------------------------
        |
        | QC is an override of the normal lead status.
        |--------------------------------------------------------------------------
        */

        $latestQcSub = DB::table(
            'lead_q_c_logs as qcl1'
        )
            ->select([
                'qcl1.lead_id',
                'qcl1.status_id',
                'qcl1.created_at',
            ])
            ->whereRaw(
                '
                qcl1.id = (
                    SELECT qcl2.id
                    FROM lead_q_c_logs qcl2
                    WHERE qcl2.lead_id = qcl1.lead_id
                    ORDER BY qcl2.created_at DESC, qcl2.id DESC
                    LIMIT 1
                )
                '
            );

        $query->leftJoinSub(
            $latestQcSub,
            'latest_qc',
            function ($join) {

                $join->on(
                    'latest_qc.lead_id',
                    '=',
                    'leads.id'
                );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | QC Declined ID
        |--------------------------------------------------------------------------
        |
        | This is the ONLY special status required for the QC override.
        | Workflow statuses remain completely dynamic.
        |--------------------------------------------------------------------------
        */

        $qcDeclinedId = Status::where(
            'model',
            'Lead'
        )
            ->where(
                'name',
                'QC Declined'
            )
            ->value('id');

        /*
        |--------------------------------------------------------------------------
        | QC Status IDs
        |--------------------------------------------------------------------------
        */

        $qcDeclinedId = Status::where('model', 'Lead')
            ->where('name', 'QC Declined')
            ->value('id');

        $qcApprovedId = Status::where('model', 'Lead')
            ->where('name', 'QC Approved')
            ->value('id');

        /*
        |--------------------------------------------------------------------------
        | Effective Status
        |--------------------------------------------------------------------------
        |
        | Lead Gen:
        |   QC Declined -> QC Declined
        |   QC Approved -> regular status
        |
        | QC / QC Manager:
        |   QC Declined -> QC Declined
        |   QC Approved -> QC Approved
        |
        | Other roles:
        |   QC does not override regular status.
        |
        |--------------------------------------------------------------------------
        */

        $isQcRole = !empty(
            array_intersect(
                ['QC', 'QC Manager'],
                $roles
            )
        );

        $isLeadGen = in_array(
            'Lead Gen',
            $roles
        );

        if ($isQcRole) {

            /*
            |--------------------------------------------------------------------------
            | QC users see the actual latest QC decision
            |--------------------------------------------------------------------------
            */

            $effectiveStatusSql = "
                CASE
                    WHEN latest_qc.status_id = {$qcApprovedId}
                        THEN {$qcApprovedId}

                    WHEN latest_qc.status_id = {$qcDeclinedId}
                        THEN {$qcDeclinedId}

                    ELSE latest_status.status_id
                END
            ";

        } elseif ($isLeadGen) {

            /*
            |--------------------------------------------------------------------------
            | Lead Gen only gets QC Declined as an override
            |--------------------------------------------------------------------------
            */

            $effectiveStatusSql = "
                CASE
                    WHEN latest_qc.status_id = {$qcDeclinedId}
                        THEN {$qcDeclinedId}

                    ELSE latest_status.status_id
                END
            ";

        } else {

            /*
            |--------------------------------------------------------------------------
            | Other roles use regular lead status
            |--------------------------------------------------------------------------
            */

            $effectiveStatusSql = 'latest_status.status_id';
        }

        /*
        |--------------------------------------------------------------------------
        | Workflow Rules
        |--------------------------------------------------------------------------
        |
        | This is the SOURCE OF TRUTH.
        |
        | We take ALL statuses configured for this role.
        |
        |--------------------------------------------------------------------------
        */

        $workflowRulesQuery = DB::table(
            'workflow_rules'
        )
            ->select(
                'status_id',
                'role_id',
                DB::raw(
                    'MIN(sort_order) as sort_order'
                )
            )
            ->where(
                'role_id',
                $roleId
            )
            ->groupBy(
                'status_id',
                'role_id'
            );
        
        /*
        |--------------------------------------------------------------------------
        | Join Current Effective Status With Workflow
        |--------------------------------------------------------------------------
        */

        $query->leftJoinSub(
            $workflowRulesQuery,
            'wr',
            function ($join) use ($effectiveStatusSql) {

                $join->on(
                    'wr.status_id',
                    '=',
                    DB::raw($effectiveStatusSql)
                );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | ROLE BASED LEAD VISIBILITY
        |--------------------------------------------------------------------------
        */
        
        if (!$auth->hasPermissionTo('lead-list-all')) {
            /*
            |--------------------------------------------------------------------------
            | Lead Gen
            |--------------------------------------------------------------------------
            |
            | Created by me
            | OR
            | Previously handled by me
            |--------------------------------------------------------------------------
            */

            if (in_array('Lead Gen', $roles)) {

                $query->where(function ($q) use (
                    $auth,
                    $morphType
                ) {

                    $q->where(
                        'leads.author_id',
                        $auth->id
                    )

                    ->orWhereExists(function ($sub) use (
                        $auth,
                        $morphType
                    ) {

                        $sub->select(
                            DB::raw(1)
                        )
                            ->from(
                                'log_entity_statuses as les'
                            )
                            ->whereColumn(
                                'les.model_id',
                                'leads.id'
                            )
                            ->where(
                                'les.model_type',
                                $morphType
                            )
                            ->where(
                                'les.author_id',
                                $auth->id
                            );
                    });
                });

            /*
            |--------------------------------------------------------------------------
            | Sales Lead
            |--------------------------------------------------------------------------
            */

            } elseif (in_array('Sales Lead', $roles)) {

                $teamMemberIds = $auth->teams()
                    ->with('members')
                    ->get()
                    ->pluck('members')
                    ->flatten()
                    ->pluck('id')
                    ->unique()
                    ->values()
                    ->toArray();

                $query->where(function ($q) use (
                    $teamMemberIds,
                    $auth,
                    $morphType
                ) {

                    if (!empty($teamMemberIds)) {

                        $q->whereIn(
                            'leads.author_id',
                            $teamMemberIds
                        );
                    }

                    $q->orWhereExists(function ($sub) use (
                        $auth,
                        $morphType
                    ) {

                        $sub->select(
                            DB::raw(1)
                        )
                            ->from(
                                'log_entity_statuses as les'
                            )
                            ->whereColumn(
                                'les.model_id',
                                'leads.id'
                            )
                            ->where(
                                'les.model_type',
                                $morphType
                            )
                            ->where(
                                'les.author_id',
                                $auth->id
                            );
                    });
                });

            /*
            |--------------------------------------------------------------------------
            | Other Roles
            |--------------------------------------------------------------------------
            |
            | Currently assigned
            | OR
            | Previously handled
            |--------------------------------------------------------------------------
            */

            } else {

                $query->where(function ($q) use (
                    $auth,
                    $morphType
                ) {

                    $q->whereHas(
                        'leadAssignees',
                        function ($assigneeQuery) use ($auth) {

                            $assigneeQuery->where(
                                'assignee_id',
                                $auth->id
                            );
                        }
                    )

                    ->orWhereExists(function ($sub) use (
                        $auth,
                        $morphType
                    ) {

                        $sub->select(
                            DB::raw(1)
                        )
                            ->from(
                                'log_entity_statuses as les'
                            )
                            ->whereColumn(
                                'les.model_id',
                                'leads.id'
                            )
                            ->where(
                                'les.model_type',
                                $morphType
                            )
                            ->where(
                                'les.author_id',
                                $auth->id
                            );
                    });
                });
            }

            /*
            |--------------------------------------------------------------------------
            | CURRENT WORKFLOW OR PREVIOUSLY HANDLED
            |--------------------------------------------------------------------------
            |
            | Current workflow:
            |
            |     effective status exists in workflow_rules
            |
            | OR
            |
            | Previously handled by this user.
            |--------------------------------------------------------------------------
            */

            $query->where(function ($q) use (
                $auth,
                $morphType
            ) {

                $q->whereNotNull(
                    'wr.status_id'
                )

                ->orWhereExists(function ($sub) use (
                    $auth,
                    $morphType
                ) {

                    $sub->select(
                        DB::raw(1)
                    )
                        ->from(
                            'log_entity_statuses as les'
                        )
                        ->whereColumn(
                            'les.model_id',
                            'leads.id'
                        )
                        ->where(
                            'les.model_type',
                            $morphType
                        )
                        ->where(
                            'les.author_id',
                            $auth->id
                        );
                });
            });
        }
        
        /*
        |--------------------------------------------------------------------------
        | DYNAMIC WORKFLOW STATUS FILTER
        |--------------------------------------------------------------------------
        |
        | This is the important part.
        |
        | status_id from request
        |          ↓
        | Status UUID
        |          ↓
        | actual status ID
        |          ↓
        | check workflow_rules for current role
        |          ↓
        | effective lead status
        |--------------------------------------------------------------------------
        */

        if (!$isAllStatus) {
            /*
            |--------------------------------------------------------------------------
            | First make sure requested status belongs to workflow
            |--------------------------------------------------------------------------
            */
            if (!$auth->hasPermissionTo('lead-list-all')) {
                $query->whereExists(function ($sub) use (
                    $roleId,
                    $requestedStatusId
                ) {

                    $sub->select(
                        DB::raw(1)
                    )
                        ->from(
                            'workflow_rules as requested_wr'
                        )
                        ->where(
                            'requested_wr.role_id',
                            $roleId
                        )
                        ->where(
                            'requested_wr.status_id',
                            $requestedStatusId
                        );
                });
            }

            /*
            |--------------------------------------------------------------------------
            | Then filter by EFFECTIVE status
            |--------------------------------------------------------------------------
            */

            $query->whereRaw(
                "({$effectiveStatusSql}) = ?",
                [$requestedStatusId]
            );
        }
        
        /*
        |--------------------------------------------------------------------------
        | Assignee Filter
        |--------------------------------------------------------------------------
        */

        if (!empty($assigneeId)) {

            $query->whereHas(
                'leadAssignees',
                function ($q) use ($assigneeId) {

                    $q->where(
                        'assignee_id',
                        $assigneeId
                    );
                }
            );
        }
        
        /*
        |--------------------------------------------------------------------------
        | Created By Filter
        |--------------------------------------------------------------------------
        */

        if (!empty($createdBy)) {

            $query->where(
                'leads.author_id',
                $createdBy
            );
        }

        /*
        |--------------------------------------------------------------------------
        | No Activity Filter
        |--------------------------------------------------------------------------
        */

        if (
            $noActivitySinceDays !== null &&
            $noActivitySinceDays !== '' &&
            is_numeric($noActivitySinceDays)
        ) {

            $days = (int) $noActivitySinceDays;

            $query->whereHas(
                'lastStatusLog',
                function ($q) use ($days) {

                    $q->where(
                        'created_at',
                        '<=',
                        now()->subDays($days)
                    );
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Date Filter
        |--------------------------------------------------------------------------
        */

        if (!empty($dateFrom)) {

            $query->whereDate(
                'leads.created_at',
                '>=',
                $dateFrom
            );
        }

        if (!empty($dateTo)) {

            $query->whereDate(
                'leads.created_at',
                '<=',
                $dateTo
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ORDERING
        |--------------------------------------------------------------------------
        */

        if ($isAllStatus) {

            /*
            |--------------------------------------------------------------------------
            | ALL
            |--------------------------------------------------------------------------
            |
            | 0 = Current workflow status
            | 1 = Previously handled / outside current workflow
            | 2 = QC Declined
            |--------------------------------------------------------------------------
            */
            
            $query->orderByRaw("
                CASE

                    WHEN {$effectiveStatusSql} = {$qcDeclinedId}
                        THEN 2

                    WHEN wr.status_id IS NOT NULL
                        THEN 0

                    ELSE 1

                END ASC
            ");

            /*
            |--------------------------------------------------------------------------
            | Workflow sort order
            |--------------------------------------------------------------------------
            */

            $query->orderByRaw(
                'COALESCE(wr.sort_order, 999999) ASC'
            );
            
        } else {

            /*
            |--------------------------------------------------------------------------
            | Specific Workflow Status
            |--------------------------------------------------------------------------
            */

            $query->orderByRaw(
                'COALESCE(wr.sort_order, 999999) ASC'
            );
        }
        
        /*
        |--------------------------------------------------------------------------
        | Default newest first
        |--------------------------------------------------------------------------
        */

        $query->orderByDesc(
            'leads.created_at'
        );
        
        /*
        |--------------------------------------------------------------------------
        | Prevent duplicate lead rows
        |--------------------------------------------------------------------------
        */

        $query->select(
            'leads.*'
        )->distinct();
        
        return $query;
    }

    // protected function applyCustomFilters($query): Builder
    // {
    //     $auth = Auth::user();
    //     $roles = $auth->getRoleNames()->toArray(); // ['Closer', 'Lead Gen', 'Sales Lead']

    //     // ----------------------------
    //     // STATUS FILTER (Dashboard redirect)
    //     // ----------------------------

    //     $status   = request('status');
    //     $with_dba   = request('with_dba') ?? 0;
    //     $dateFrom = request('date_from') ?? now()->startOfMonth()->toDateString();
    //     $dateTo   = request('date_to') ?? now()->endOfMonth()->toDateString();

    //     if (!empty($status)) {
    //         // overdue case
    //         if ($status === 'overdue') {

    //             $query->whereHas('lastStatusLog', function ($q) use ($dateFrom, $dateTo) {
    //                 $q->whereBetween('created_at', [$dateFrom, $dateTo])
    //                 ->where('created_at', '<=', now()->subDays(14));
    //             })
    //             ->has('statusLogs', '=', 1);

    //         } else {

    //             // normal status filter
    //             $statusId = Status::where('model', 'Lead')->where('name', $status)->value('id');

    //             if ($statusId) {
    //                 $query->whereHas('lastStatusLog', function ($qr) use ($statusId, $with_dba, $dateFrom, $dateTo) {
    //                     $qr->where('status_id', $statusId)
    //                     ->whereBetween('created_at', [$dateFrom, $dateTo]);
    //                 });

    //                 // apply ONLY when needed
    //                 if ($status === 'Sale Generated' && $with_dba) {
    //                     $query->whereDoesntHave('dba');
    //                 }
    //             }
    //         }
    //     }

    //     // ----------------------------
    //     // ROLE-BASED LEAD FILTERING
    //     // ----------------------------
    //     $roleId = $auth->roles->first()?->id;
    //     // if (!$auth->hasRole('Admin') && !$auth->hasRole('HOS(Head of sale)')) {
    //     if (!auth()->user()->hasPermissionTo('lead-list-all')) {

    //         if (in_array('Lead Gen', $roles)) {
    //             // Leads created by this user
    //             $query->where('leads.author_id', $auth->id);

    //         } elseif (in_array('Sales Lead', $roles)) {

    //             // Get team member IDs
    //             $teamMemberIds = $auth->teams()
    //                 ->with('members')
    //                 ->get()
    //                 ->pluck('members')
    //                 ->flatten()
    //                 ->pluck('id')
    //                 ->toArray();

    //             $query->whereIn('leads.author_id', $teamMemberIds);

    //         }else{
    //             $query->whereHas('leadAssignees', function ($q) use ($auth) {
    //                 $q->where('assignee_id', $auth->id);
    //             });
    //         }

    //         $latestStatusSub = DB::table('log_entity_statuses as les1')
    //             ->select([
    //                 'les1.model_id',
    //                 'les1.status_id',
    //                 'les1.created_at'
    //             ])
    //             ->where('les1.model_type', 'Lead')
    //             ->whereRaw('les1.id = (
    //                 SELECT les2.id
    //                 FROM log_entity_statuses les2
    //                 WHERE les2.model_type = "Lead"
    //                 AND les2.model_id = les1.model_id
    //                 ORDER BY les2.created_at DESC, les2.id DESC
    //                 LIMIT 1
    //             )');

    //         /*
    //         |--------------------------------------------------------------------------
    //         | Join latest status + workflow sort order
    //         |--------------------------------------------------------------------------
    //         */

    //         $query->joinSub($latestStatusSub, 'latest_status', function ($join) {
    //             $join->on('latest_status.model_id', '=', 'leads.id');
    //         });

    //         $query->leftJoinSub(
    //             DB::table('workflow_rules')
    //                 ->select('status_id', 'role_id', DB::raw('MIN(sort_order) as sort_order'))
    //                 ->where('role_id', $roleId)
    //                 ->groupBy('status_id', 'role_id'),
    //             'wr',
    //             function ($join) {
    //                 $join->on('wr.status_id', '=', 'latest_status.status_id');
    //             }
    //         );

    //         $query->where(function ($q) use ($auth) {

    //             // Current workflow lead
    //             $q->whereNotNull('wr.status_id')

    //             // OR lead was previously handled by this user
    //             ->orWhereExists(function ($sub) use ($auth) {

    //                 $sub->select(DB::raw(1))
    //                     ->from('log_entity_statuses as les')
    //                     ->whereColumn('les.model_id', 'leads.id')
    //                     ->where('les.model_type', 'Lead')
    //                     ->where('les.author_id', $auth->id);

    //             });

    //         });

    //         //added new code for ordering of qc declined or approved.
    //         if($auth->hasRole('QC') || $auth->hasRole('QC Manager')){
    //             $qcApprovedId = Status::where('name', 'QC Approved')->value('id');
    //             $qcDeclinedId = Status::where('name', 'QC Declined')->value('id');

    //             $query->leftJoinSub(
    //                 DB::table('lead_q_c_logs')
    //                     ->select(
    //                         'lead_id',
    //                         DB::raw("
    //                             MAX(
    //                                 CASE
    //                                     WHEN status_id = {$qcApprovedId} THEN 1
    //                                     WHEN status_id = {$qcDeclinedId} THEN 2
    //                                     ELSE 0
    //                                 END
    //                             ) as qc_priority
    //                         ")
    //                     )
    //                     ->groupBy('lead_id'),
    //                 'qcl',
    //                 function ($join) {
    //                     $join->on('qcl.lead_id', '=', 'leads.id');
    //                 }
    //             );

    //             $query->orderByRaw('COALESCE(qcl.qc_priority, 0) ASC')
    //             ->orderByRaw('COALESCE(wr.sort_order, 999999) ASC')
    //             ->orderByDesc('leads.created_at')
    //             ->select('leads.*');
    //         }else{
    //             $query->orderByRaw('CASE WHEN wr.status_id IS NULL THEN 1 ELSE 0 END')
    //                 ->orderByRaw('COALESCE(wr.sort_order,999999)')
    //                 ->orderByDesc('leads.created_at')
    //                 ->select('leads.*');
    //         }
    //     }

    //     // ----------------------------
    //     // EXISTING NO-ACTIVITY FILTER
    //     // ----------------------------
    //     $noActivitySinceDays = request('no_activity_since_days');
    //     if ($noActivitySinceDays && is_numeric($noActivitySinceDays)) {
    //         $days = (int) $noActivitySinceDays;
    //         $query->where('leads.author_id', '>=', now()->subDays($days))
    //             ->whereHas('statusLogs'); // only ensure logs exist
    //     }
        
    //     // ----------------------------
    //     // STATUS FILTER (optional additional)
    //     // ----------------------------
    //     $status_id = request('status_id');
    //     if(isset($status_id) && !empty($status_id)){
    //         $statusId = Status::where('uuid', $status_id)->value('id');
    //         $query->whereHas('lastStatusLog', function($qr) use ($statusId){
    //             $qr->where('status_id', $statusId);
    //         });
    //     }

    //     return $query;
    // }
}
