<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ManufacturerResource;
use App\Models\Manufacturer;
use App\Repositories\Contracts\ManufacturerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ManufacturerRepository extends BaseRepository implements ManufacturerRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Manufacturer $model)
    {
        parent::__construct($model, ManufacturerResource::class);
    }

    /**
     * Get search callback for Manufacturer model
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
