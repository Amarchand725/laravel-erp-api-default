<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\BrandCategoryResource;
use App\Models\BrandCategory;
use App\Repositories\Contracts\BrandCategoryRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class BrandCategoryRepository extends BaseRepository implements BrandCategoryRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(BrandCategory $model)
    {
        parent::__construct($model, BrandCategoryResource::class);
    }

    /**
     * Get search callback for BrandCategory model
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