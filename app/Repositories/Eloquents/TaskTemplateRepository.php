<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\TaskTemplateResource;
use App\Models\TaskTemplate;
use App\Repositories\Contracts\TaskTemplateRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TaskTemplateRepository extends BaseRepository implements TaskTemplateRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(TaskTemplate $model)
    {
        parent::__construct($model, TaskTemplateResource::class);
    }

    /**
     * Get search callback for TaskTemplate model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('priority', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}