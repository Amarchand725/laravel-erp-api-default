<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\TeamResource;
use App\Models\Team;
use Illuminate\Database\Eloquent\Model;
use App\Repositories\Contracts\TeamRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class TeamRepository extends BaseRepository implements TeamRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Team $model)
    {
        parent::__construct($model, TeamResource::class);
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
            $query->where('name', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        $auth = Auth::user();

        /**
         * -------------------------------------------------------
         * 1. TEAM–BASED VISIBILITY (same logic as DBA)
         * -------------------------------------------------------
         */
        if (!$auth->hasRole('Admin')) {

            // Get team members
            $teams = $auth->teams()->with('members')->get();

            $userIds = $teams
                ->pluck('members')
                ->flatten()
                ->pluck('id')
                ->toArray();

            // Add self
            $userIds[] = $auth->id;

            // Unique IDs
            $userIds = array_unique($userIds);
            
            /**
             * Leads ownership is tracked via statusLogs.assignee_id
             */
            $query->whereHas('members', function ($q) use ($userIds) {
                $q->whereIn('user_id', $userIds);
            });
        }

        return $query;
    }
}