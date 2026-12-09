<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\StatusResource;
use App\Models\RoleStatus;
use App\Models\Status;
use App\Models\StatusLock;
use App\Models\WorkflowRule;
use App\Repositories\Contracts\StatusRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class StatusRepository extends BaseRepository implements StatusRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    public function __construct(Status $model)
    {
        parent::__construct($model, StatusResource::class);
    }

    /**
     * Get search callback for status model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {
            $query->where('name', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        $auth = Auth::user();

        // Skip filtering for admin
        if ($auth->hasRole('Admin')) {
            return $query;
        }
        
        $roleId = $auth->roles->first()?->id;
        
        if ($roleId && isset(request('conditions')['model']) && request('conditions')['model']=='Lead') {
            $allowedStatuses = WorkflowRule::where('role_id', $roleId)->where('is_can_view', 1)
                ->pluck('status_id');

            $query->whereIn('id', $allowedStatuses);
        }

        return $query;
    }
}
