<?php

namespace App\Repositories\Eloquents;

use App\Models\Attachment;
use Illuminate\Support\Str;
use App\Helpers\FileUploader;
use App\Http\Resources\AttachmentResource;
use App\Mail\DocumentRejectedMail;
use App\Models\Status;
use App\Models\User;
use App\Repositories\Eloquents\BaseRepository;
use App\Repositories\Contracts\AttachmentRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AttachmentRepository extends BaseRepository implements AttachmentRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Attachment $model)
    {
        parent::__construct($model, AttachmentResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $modelClass = "\\App\\Models\\{$payload['model_type']}";
        $column = Str::isUuid($payload['model_id']) ? 'uuid' : 'id';

        if (!class_exists($modelClass)) {
            throw new \InvalidArgumentException("Model class {$modelClass} does not exist.");
        }

        $parentModel = $modelClass::where($column, $payload['model_id'])->first();
        $uploadPath = Str::plural(strtolower($payload['model_type']));
        $disk = $payload['disk'] ?? null;
        $comment = $payload['comment'] ?? null;
        $status = $payload['status'] ?? 0;
        $from = $payload['from'] ?? null;
        
        $title = isset($payload['file_title']) ? $payload['file_title'] : null;

        $uploadedFile = FileUploader::uploadFile(
            $payload['file'],
            $parentModel,
            $uploadPath,
            $title,
            null,
            $comment,
            $status,
            null,
            $disk
        );

        // If team selected
        if (isset($from) && $from != null && $from=='customer') {
            $model = $parentModel; //Lead
            $rolesToAssignNotification = ['Account Manager', 'QA / IUW'];
            
            $assigneeUsers = User::whereHas('roles', function ($query) use ($rolesToAssignNotification) {
                $query->whereIn('name', $rolesToAssignNotification);
            })->get();

            // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
            if ($assigneeUsers && count($assigneeUsers)) {
                foreach ($assigneeUsers as $user) {
                    $link = rtrim(env('FULL_APP_URL'), '/') . '/leads/' . $model->uuid;
                    $attachmentTitle = $uploadedFile->title ?? 'N/A';
                    $leadName = $model->name ?? 'N/A';
                    $model->notifyUser(
                        $user,
                        "New Attachment Received",
                        "A new attachment '{$attachmentTitle}' has been uploaded for lead '{$leadName}'.",
                        $link,
                        'lead_status_updated'
                    );

                    // OneSignal push
                    if ($user->onesignal_player_id) {
                        sendOneSignal(
                            $user->id,
                            "New Attachment Received",
                            "A new attachment '{$attachmentTitle}' has been uploaded for lead '{$leadName}'.",
                            $link
                        );
                    }
                }
            }
        }

        return $isResource && $this->resource
        ? $this->resource::make($uploadedFile)
        : $uploadedFile;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $payload['attachment_id'] = $model->id;
        $column = Str::isUuid($payload['model_id']) ? 'uuid' : 'id';
        
        $modelClass = "\\App\\Models\\{$payload['model_type']}";

        if (!class_exists($modelClass)) {
            throw new \InvalidArgumentException("Model class {$modelClass} does not exist.");
        }

        $parentModel = $modelClass::where($column, $payload['model_id'])->first();

        if (!$parentModel) {
            throw new \InvalidArgumentException("Parent model not found.");
        }

        $uploadPath = Str::plural(strtolower($payload['model_type']));
        $disk = $payload['disk'] ?? null;
        $comment = $payload['comment'] ?? null;
        $status = $payload['status'] ?? 0;
        $title = $payload['file_title'] ?? null;

        /*
        |-----------------------------------------
        | UPDATE FLOW
        |-----------------------------------------
        */
        if (!empty($payload['attachment_id'])) {

            $attachment = Attachment::find($payload['attachment_id']);

            // Replace file ONLY if new file is provided
            if (!empty($payload['file'])) {

                $uploadedFile = FileUploader::uploadFile(
                    $payload['file'],
                    $parentModel,
                    $uploadPath,
                    $title,
                    null,
                    $comment,
                    $status,
                    null,
                    $disk,
                    $attachment->id
                );

                // Send notification to responsible persons
                if ($attachment->status==1) { //1=rejected document re-uploaded by customer 
                    $lead = $model->lead;
                    $rolesToAssignNotification = ['Account Manager', 'QA / IUW'];

                    $assigneeUsers = User::whereHas('roles', function ($query) use ($rolesToAssignNotification) {
                        $query->whereIn('name', $rolesToAssignNotification);
                    })->get();

                    // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
                    if ($assigneeUsers && count($assigneeUsers)) {
                        foreach ($assigneeUsers as $user) {
                            $link = rtrim(env('FULL_APP_URL'), '/') . '/leads/' . $lead->uuid;
                            $attachmentTitle = $model->title ?? 'N/A';
                            $leadName = $lead->name ?? 'N/A';
                            $model->notifyUser(
                                $user,
                                "Resolved Document Reuploaded",
                                "The customer has reuploaded the requested document '{$attachmentTitle}' for lead '{$leadName}'.",
                                $link,
                                'lead_status_updated'
                            );

                            // OneSignal push
                            if ($user->onesignal_player_id) {
                                sendOneSignal(
                                    $user->id,
                                    "Resolved Document Reuploaded",
                                    "The customer has reuploaded the requested document '{$attachmentTitle}' for lead '{$leadName}'.",
                                    $link
                                );
                            }
                        }
                    }
                }

                return $isResource && $this->resource
                    ? $this->resource::make($attachment)
                    : $attachment;
            }
        }

        /*
        |-----------------------------------------
        | CREATE FLOW (existing logic)
        |-----------------------------------------
        */

        $uploadedFile = FileUploader::uploadFile(
            $payload['file'],
            $parentModel,
            $uploadPath,
            $title,
            null,
            $comment,
            $status,
            null,
            $disk,
            null
        );

        return $isResource && $this->resource
            ? $this->resource::make($uploadedFile)
            : $uploadedFile;
    }

    public function statusModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload);
        $model->save();
        
        // If team selected
        if (!empty($payload['status']) && $payload['status']==1) { //1=rejected
            $lead = $model->lead;
            
            //notification 
            $link = rtrim(config('system.client_login_portal_base_url'), '/') . '/login';
            $title = $model->title ?? 'N/A';
            $assignee = $lead->customer ?? 'N/A';
            
            if(!empty($assignee)){
                $model->notifyUser(
                    $assignee,
                    "Attachment Rejected",
                    "Your attachment '{$title}' has been rejected during the review process. Please upload a revised version.",
                    $link,
                    'attachment_rejected',
                    false // don't send default notification email
                );

                $customerName = !empty($model->lead) ? $model->lead->name: null;
                $reason = $model->comment ?? 'The uploaded document could not be verified. Please review the document and upload a clear, valid copy.';
                

                // Document Rejected email
                if($assignee->is_subscribed){
                    Mail::to($lead->email)
                        ->queue(new DocumentRejectedMail($model->title, $reason, $customerName, $assignee));

                    Log::info("Customer reject document email queued for {$model->email}");
                }

                // OneSignal push
                if ($assignee->onesignal_player_id) {
                    sendOneSignal(
                        $assignee->id,
                        "Attachment Rejected",
                        "Your attachment '{$title}' has been rejected during the review process. Please upload a revised version.",
                        $link
                    );
                }
            }
        }elseif(!empty($payload['status']) && $payload['status']==2){ //Resolved
            $lead = $model->lead;
            
            //notification 
            $link = rtrim(config('system.client_login_portal_base_url'), '/') . '/login';
            $title = $model->title ?? 'N/A';
            $assignee = $lead->customer ?? 'N/A';
            
            if(!empty($assignee)){
                $model->notifyUser(
                    $assignee,
                    "Document Approved",
                    "Your document '{$title}' has been reviewed and approved. No further action is required.",
                    $link,
                    'document_approved'
                );

                // OneSignal push
                if ($assignee->onesignal_player_id) {
                    sendOneSignal(
                        $assignee->id,
                        "Document Approved",
                        "Your document '{$title}' has been reviewed and approved. No further action is required.",
                        $link
                    );
                }
            }            
        }

        if (Auth::user()->hasPermissionTo('attachment-resolved-iuw') || Auth::user()->hasPermissionTo('attachment-hold-iuw')) {

            $lead = $model->lead;

            // Total attachments of this lead
            $totalAttachments = $lead->attachments()->count();

            // Attachments that are NOT resolved
            $pendingAttachments = $lead->attachments()
                ->where('status', '!=', 2)
                ->count();

            // Decide status
            $statusName = $pendingAttachments == 0
                ? 'Resolved IUW'
                : 'Hold IUW';

            $statusId = Status::where('model', 'Lead')
                ->where('name', $statusName)
                ->value('id');

            $logStatuses['description'] = $payload['description'] ?? null;
            $logStatuses['status_id'] = $statusId;
            $logStatuses['model_id'] = $lead->id;
            $logStatuses['model_type'] = $lead->getMorphClass();

            $log = $lead->statusLogs()->make();
            $log->toFill($logStatuses);
            $log->save();
        }
        
        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for Attachment model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('name', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}