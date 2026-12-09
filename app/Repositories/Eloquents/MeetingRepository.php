<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\MeetingResource;
use Illuminate\Database\Eloquent\Model;
use App\Models\Meeting;
use App\Models\Status;
use App\Repositories\Contracts\MeetingRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Http;

class MeetingRepository extends BaseRepository implements MeetingRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Meeting $model)
    {
        parent::__construct($model, MeetingResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload);
        $model->save();

        $log = $model->statusLogs()->firstOrNew();
        $log->toFill($payload, ['time_zone','start_date_time','end_date_time']);
        $log->save();

        $model->attendees()->sync($payload['assignees']);
        $model->lead->assignees()->sync($payload['assignees']);

        // 🔥 After transaction commit → Try Google Sync
        if($model->attendees->first()){
            handleGoogleBooking($model, $payload);
        }

        $logStatuses['status_id'] = $payload['status_id'];
        // $logStatuses['assignee_id'] = $payload['assignee_id'];
        $logStatuses['model_id'] = $model->id;
        $logStatuses['model_type'] = $model->getMorphClass();

        $log = $model->statusLogs()->firstOrNew();
        $log->toFill($logStatuses);
        $log->save();

        // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
        $assignees = $model->attendees; // belongsTo
        if ($assignees && $assignees->count()) {
            foreach ($assignees as $user) {
                $link = rtrim(env('FULL_APP_URL'), '/') . '/meetings/' . $model->uuid;
                $leadName = $model->lead->name ?? 'N/A';
                $model->notifyUser(
                    $user,
                    'Meeting Scheduled',
                    "Meeting for '{$leadName}' has been scheduled.",
                    $link,
                    'meeting_scheduled'
                );

                // OneSignal push
                if ($user->onesignal_player_id) {
                    sendOneSignal(
                        $user->onesignal_player_id,
                        'Meeting Scheduled',
                        "Meeting for '{$leadName}' has been scheduled.",
                        $link
                    );
                }
            }
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload);
        $model->save();

        $log = $model->statusLogs()->firstOrNew();
        $log->toFill($payload, ['time_zone','start_date_time','end_date_time']);
        $log->save();

        if (!empty($payload['assignees'])) {
            $model->attendees()->sync($payload['assignees']);
            $model->lead->assignees()->sync($payload['assignees']);

            // 🔥 After transaction commit → Try Google Sync
            if($model->attendees->first()){
                handleGoogleBooking($model, $payload);
            }
        }

        $logStatues['status_id'] = $payload['status_id'];
        // $logStatues['assignee_id'] = $payload['assignee_id'];
        $logStatues['model_id'] = $model->id;
        $logStatues['model_type'] = $model->getMorphClass();

        $log = $model->statusLogs()->firstOrNew();
        $log->toFill($logStatues);
        $log->save();

        // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
        $assignees = $model->attendees; // belongsTo
        if ($assignees && $assignees->count()) {
            foreach ($assignees as $user) {
                $link = rtrim(env('FULL_APP_URL'), '/') . '/meetings/' . $model->uuid;
                $leadName = $model->lead->name ?? 'N/A';
                $model->notifyUser(
                    $user,
                    'Meeting Scheduled',
                    "Meeting for '{$leadName}' has been scheduled.",
                    $link,
                    'meeting_scheduled'
                );

                // OneSignal push
                if ($user->onesignal_player_id) {
                    sendOneSignal(
                        $user->onesignal_player_id,
                        'Meeting Scheduled',
                        "Meeting for '{$leadName}' has been scheduled.",
                        $link
                    );
                }
            }
        }
        
        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateStatus(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload);
        $model->save();

        // $model->attendees()->syncWithoutDetaching($payload['assignees']);

        $logStatues['date'] = $payload['date'] ?? NULL;
        $logStatues['description'] = $payload['description'];
        $logStatues['status_id'] = $payload['status_id'];
        // $logStatues['assignee_id'] = $model->assignee_id;
        $logStatues['model_id'] = $model->id;
        $logStatues['model_type'] = $model->getMorphClass();

        $log = $model->statusLogs()->make();
        $log->toFill($logStatues);
        $log->save();

        // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
        $assignees = $model->attendees; // belongsTo
        if ($assignees && $assignees->count()) {
            foreach ($assignees as $user) {
                $link = rtrim(env('FULL_APP_URL'), '/') . '/meetings/' . $model->uuid;
                $leadName = $model->lead->name ?? 'N/A';
                $model->notifyUser(
                    $user,
                    'Meeting Scheduled',
                    "Your meeting for '{$leadName}' lead has been scheduled.",
                    $link,
                    'meeting_scheduled'
                );

                // OneSignal push
                if ($user->onesignal_player_id) {
                    sendOneSignal(
                        $user->onesignal_player_id,
                        'Meeting Scheduled',
                        "Your meeting for '{$leadName}' lead has been scheduled.",
                        $link
                    );
                }
            }
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for Meeting model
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
        // ----------------------------
        // STATUS FILTER (optional additional)
        // ----------------------------
        $status_id = request('status_id');
        if(isset($status_id) && !empty($status_id)){
            $statusId = Status::where('uuid', $status_id)->value('id');
            $query->where('status_id', $statusId);
        }
        
        return $query;
    }
}