<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\AgentCallReportResource;
use App\Models\AgentCallReport;
use App\Repositories\Contracts\AgentCallReportRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class AgentCallReportRepository extends BaseRepository implements AgentCallReportRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(AgentCallReport $model)
    {
        parent::__construct($model, AgentCallReportResource::class);
    }

    /**
     * Get search callback for Brand model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {
            $query->whereHas('agent', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
            })

            // Search by Assigned Number
            ->orWhereHas('assignedNumber', function ($numberQuery) use ($search) {
                $numberQuery->where('phone_number', 'like', "%{$search}%");
            });

        };
    }
    protected function applyCustomFilters($query): Builder
    {
        $auth = Auth::user();

        if (!$auth->hasRole('Admin')) {
            $query->where('user_id', $auth->id);
        }

        return $query;
    }
}