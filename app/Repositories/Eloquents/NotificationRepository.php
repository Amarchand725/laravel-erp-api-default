<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Model;
use App\Repositories\Contracts\NotificationRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class NotificationRepository extends BaseRepository implements NotificationRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Notification $model)
    {
        parent::__construct($model, NotificationResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {   
        $model = $this->model->make();
        $model->toFill($payload);
        $model->save();
        
        if (!empty($payload['members'])) {
            $model->members()->sync($payload['members']);

            // ✅ Notify each member after sync
            $members = $model->members; // Assuming relation: hasMany/belongsToMany
            if ($members && $members->count()) {
                foreach ($members as $member) {
                    $role = $member->pivot->role ?? 'member'; // if using a pivot table with a 'role' field
                    $teamName = $model->name??'N/A';
                    if ($role === 'lead') {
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
                }
            }
        }
        
        return $this->resource && $isResource ? $this->resource::make($model) : $model; 
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {   
        $model->toFill($payload); 
        $model->save();

        if (!empty($payload['members'])) {
            $model->members()->detach();
            $model->members()->attach($payload['members']);
     
            // ✅ Notify each member after sync
            $members = $model->members; // Assuming relation: hasMany/belongsToMany
            if ($members && $members->count()) {
                foreach ($members as $member) {
                    $role = $member->pivot->role ?? 'member'; // if using a pivot table with a 'role' field
                    $teamName = $model->name??'N/A';
                    if ($role === 'lead') {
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
                }
            }
        }
        
        return $this->resource && $isResource ? $this->resource::make($model) : $model; 
    }

    /**
     * Get search callback for Team model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('notifiable_type', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query->where('notifiable_id', Auth::id());
    }
}