<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\EquipmentTypeResource;
use App\Models\EquipmentType;
use App\Repositories\Contracts\EquipmentTypeRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class EquipmentTypeRepository extends BaseRepository implements EquipmentTypeRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(EquipmentType $model)
    {
        parent::__construct($model, EquipmentTypeResource::class);
    }

    /**
     * Get search callback for EquipmentType model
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
