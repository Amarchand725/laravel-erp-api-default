<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\BusinessCategoryResource;
use App\Models\BusinessCategory;
use App\Repositories\Contracts\BusinessCategoryRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class BusinessCategoryRepository extends BaseRepository implements BusinessCategoryRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(BusinessCategory $model)
    {
        parent::__construct($model, BusinessCategoryResource::class);
    }

    /**
     * Get search callback for BusinessCategory model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('name', 'like','%'. $search .'%')
                ->orWhere('risk_level', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}