<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\BrandResource;
use App\Models\Brand;
use App\Repositories\Contracts\BrandRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class BrandRepository extends BaseRepository implements BrandRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Brand $model)
    {
        parent::__construct($model, BrandResource::class);
    }

    /**
     * Get search callback for Brand model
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