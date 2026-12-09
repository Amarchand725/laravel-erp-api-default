<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\WorkflowRuleResource;
use App\Models\WorkflowRule;
use App\Repositories\Contracts\WorkflowRuleRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WorkflowRuleRepository extends BaseRepository implements WorkflowRuleRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(WorkflowRule $model)
    {
        parent::__construct($model, WorkflowRuleResource::class);
    }

    /**
     * Get search callback for WorkflowRule model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {

            $query->where(function ($q) use ($search) {

                $q->where('description', 'like', "%{$search}%")
                ->orWhere('is_disabled', 'like', "%{$search}%")
                ->orWhere('is_can_view', 'like', "%{$search}%")
                ->orWhere('sort_order', 'like', "%{$search}%")

                // Role search
                ->orWhereHas('role', function ($role) use ($search) {
                    $role->where('name', 'like', "%{$search}%");
                })

                // Status search
                ->orWhereHas('status', function ($status) use ($search) {
                    $status->where('name', 'like', "%{$search}%");
                });
            });
        };
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        if (!empty($payload['statuses'])) {
            foreach ($payload['statuses'] as $status) {
                $status['role_id'] = $payload['role_id'];
                $status['description'] = $payload['description'];
                
                $model = $this->model->make();
                $model->toFill($status);
                $model->save();
            }
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        if (!empty($payload['statuses'])) {
            foreach ($payload['statuses'] as $status) {
                $status['role_id'] = $payload['role_id'];
                $status['description'] = $payload['description'];

                $model->toFill($status);
                $model->save();
            }
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}