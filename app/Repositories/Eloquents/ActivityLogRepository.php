<?php

namespace App\Repositories\Eloquents;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use App\Http\Resources\ActivityLogResource;
use App\Repositories\Eloquents\BaseRepository;
use App\Repositories\Contracts\ActivityLogRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogRepository extends BaseRepository implements ActivityLogRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Activity $model)
    {
        parent::__construct($model, ActivityLogResource::class);
    }

    public function showModel(Model $model, array $relations = [], bool $isResource = true)
    {   
        $model->load(array_merge($this->defaultRelations, $relations));
        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for Dba model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('log_name', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}
