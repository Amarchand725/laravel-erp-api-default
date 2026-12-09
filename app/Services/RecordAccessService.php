<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use App\Models\LogEntityStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecordAccessService
{
    /**
     * Determine whether a user can access a given record.
     *
     * @param \App\Models\User $user
     * @param string $module   // e.g. 'dba', 'lead'
     * @param mixed $recordIdOrUuid
     * @return bool
     */
    public function canAccess($user, string $module, $recordIdOrUuid): bool
    {
        $moduleConfig = Config::get("access.modules.$module");
        
        if (!$moduleConfig) {
            Log::warning("RecordAccessService: module [$module] not configured");
            return false;
        }
        
        $modelClass = $moduleConfig['model'];
        $ownerGetter = $moduleConfig['owner_getter'] ?? 'owner_column';
        
        // fetch record by uuid or id
        $record = $modelClass::where('uuid', $recordIdOrUuid)->first();
        
        if (!$record) {
            return false;
        }
        
        // Admin bypass
        if ($user->hasAnyRole(Config::get('access.admin_roles', []))) {
            return true;
        }

        // determine assignee / owner id
        $assigneeId = null;
        
        // if ($ownerGetter === 'assignee_from_log') {
        //     $logModel = $moduleConfig['log_model'] ?? LogEntityStatus::class;
            
        //     $log = $logModel::where('model_type', $record->getMorphClass())
        //             ->where('model_id', $record->id)
        //             ->where('user_id', $user->id)
        //             // ->latest('created_at')
        //             ->first();
        //     if(isset($log->user_id)){
        //         $assigneeId = $log?->user_id;
        //     }elseif(isset($log->assignee_id)){
        //         $assigneeId = $log?->assignee_id;
        //     }
        // }
        
        if ($ownerGetter === 'assignee_from_log') {
            if ($module === 'lead') {
                // $exists = DB::table('entity_relationships')
                //     ->where('model_type', $record->getMorphClass())
                //     ->where('model_id', $record->id)
                //     ->where('user_id', $user->id)
                //     ->exists();
                
                // if ($exists) {
                //     $assigneeId = $user->id;
                // }
                
                // Get all team members including self
                $teamMemberIds = DB::table('team_user')
                    ->whereIn('team_id', $user->teams()->pluck('id'))
                    ->pluck('user_id')
                    ->push($user->id) // just in case self is not included
                    ->unique()
                    ->toArray();
                
                $exists = DB::table('leads')
                    ->where('leads.id', $record->id)
                    ->where(function ($query) use ($teamMemberIds) {
                        $query->whereIn('leads.author_id', $teamMemberIds)
                            ->orWhereExists(function ($subQuery) use ($teamMemberIds) {
                                $subQuery->select(DB::raw(1))
                                    ->from('entity_relationships')
                                    ->whereColumn('entity_relationships.model_id', 'leads.id')
                                    ->whereIn('entity_relationships.user_id', $teamMemberIds);
                                    // add extra condition here if needed:
                                    // ->where('entity_relationships.role', 'closer');
                            });
                    })
                    ->exists();
                           
                if ($exists) {
                    $assigneeId = $user->id;
                }
            } else {

                $logModel = $moduleConfig['log_model'];

                $log = $logModel::where('model_type', $record->getMorphClass())
                    ->where('model_id', $record->id)
                    ->where(function ($q) use ($user) {
                        $q->where('assignee_id', $user->id)
                        ->orWhere('user_id', $user->id);
                    })
                    ->latest()
                    ->first();

                if ($log) {
                    $assigneeId = $log->assignee_id ?? $log->user_id;
                }
            }
        }else if($ownerGetter == 'assignee_from_pivot') {
             // Check pivot table: team_users
            $exists = $moduleConfig['log_model']::where('team_id', $record->id)
                ->where('user_id', $user->id)
                ->exists();
            if($exists){
                $assigneeId = $user->id;
            }else{
               $assigneeId = null;
            }
        }else if($ownerGetter == 'assignee_from_users') {
            // Check pivot table: team_users
            $exists = $moduleConfig['log_model']::where('user_id', $record->id)->exists();
            if($exists || $user->id==$record->id){
                $assigneeId = $record->id;
            }else{
               $assigneeId = null;
            }
        }
        
        // if no assignee found -> deny access
        if (!$assigneeId) {
            return false;
        }
        
        // Self-only users (customers, sales user, etc.)
        if ($user->hasAnyRole(Config::get('access.self_roles', []))) {
            return (int) $assigneeId === (int) $user->id;
        }

        // Team-level roles: can access own + team members
        if ($user->hasAnyRole(Config::get('access.team_roles', []))) {
            // allow if assigned to user
            if ((int) $assigneeId === (int) $user->id) {
                return true;
            }else{
                // Load all team members
                $teams = $user->teams()->with('members')->get();
                
                $teamMemberIds = $teams->pluck('members')   // collection of members
                                    ->flatten()          // flatten nested collections
                                    ->pluck('id')        // extract IDs
                                    ->toArray();

                if (in_array((int) $assigneeId, array_map('intval', $teamMemberIds))) {
                    // Assignee is allowed
                    return true;
                } else {
                    // Assignee not allowed
                    return false;
                }
            }
        }

        // default deny
        return false;
    }

    /**
     * Filter a query builder to only include records accessible to the user.
     * This is helpful for list endpoints.
     *
     * Usage: RecordAccessService::filterQuery($user, 'dba', Dba::query())
     */
    public function filterQuery($user, string $module, $query)
    {
        $moduleConfig = Config::get("access.modules.$module");
        $modelClass = $moduleConfig['model'];

        // Admin returns unfiltered
        if ($user->hasAnyRole(Config::get('access.admin_roles', []))) {
            return $query;
        }

        // For owner_from_log scenario, we need to JOIN log table or query log entity
        $ownerGetter = $moduleConfig['owner_getter'] ?? 'owner_column';

        if ($ownerGetter === 'assignee_from_log') {
            $logModel = $moduleConfig['log_model'];
            $logTable = (new $logModel)->getTable();
            $modelTable = (new $modelClass)->getTable();

            // We'll filter by latest assignee => simplest approach: get allowed assignee ids first
            if ($user->hasAnyRole(Config::get('access.self_roles', []))) {
                $allowedAssigneeIds = [(int)$user->id];
            } elseif ($user->hasAnyRole(Config::get('access.team_roles', []))) {
                // $allowedAssigneeIds = array_merge(
                //     [(int)$user->id],
                //     $user->teams()->toArray()
                // );
                $teams = $user->teams()->with('members')->get();

                $teamMemberIds = $teams->pluck('members')
                    ->flatten()
                    ->pluck('id')
                    ->toArray();

                $allowedAssigneeIds = array_merge(
                    [(int) $user->id],
                    array_map('intval', $teamMemberIds)
                );
            } else {
                $allowedAssigneeIds = [];
            }

            if ($module == 'lead') {

                $ids = DB::table('entity_relationships as er')
                    ->select('er.model_id')
                    ->where('er.model_type', $modelClass)
                    ->whereIn('er.user_id', $allowedAssigneeIds)
                    ->groupBy('er.model_id')
                    ->pluck('model_id')
                    ->toArray();

            } else {

                $ids = DB::table($logTable . ' as l')
                    ->select('l.model_id')
                    ->where('l.model_type', $modelClass)
                    ->whereIn('l.assignee_id', $allowedAssigneeIds)
                    ->groupBy('l.model_id')
                    ->pluck('model_id')
                    ->toArray();
            }

            return $query->whereIn($modelTable . '.id', $ids);
        } else {
            // owner column on model
            if ($user->hasAnyRole(Config::get('access.self_roles', []))) {
                return $query->where($moduleConfig['owner_column'], $user->id);
            } elseif ($user->hasAnyRole(Config::get('access.team_roles', []))) {
                $teamIds = $user->teams()->toArray();
                $allowed = array_merge([$user->id], $teamIds);
                return $query->whereIn($moduleConfig['owner_column'], $allowed);
            }
        }

        return $query->whereRaw('1=0'); // default deny
    }
}
