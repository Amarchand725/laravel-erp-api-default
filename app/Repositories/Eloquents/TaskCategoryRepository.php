<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\TaskCategoryResource;
use App\Models\TaskCategory;
use App\Repositories\Contracts\TaskCategoryRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class TaskCategoryRepository extends BaseRepository implements TaskCategoryRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(TaskCategory $model)
    {
        parent::__construct($model, TaskCategoryResource::class);
    }

    /**
     * Get search callback for TaskCategory model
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