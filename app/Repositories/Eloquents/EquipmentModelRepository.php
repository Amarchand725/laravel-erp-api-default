<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\EquipmentModelResource;
use App\Models\EquipmentModel;
use App\Repositories\Contracts\EquipmentModelRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class EquipmentModelRepository extends BaseRepository implements EquipmentModelRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(EquipmentModel $model)
    {
        parent::__construct($model, EquipmentModelResource::class);
    }

    /**
     * Get search callback for EquipmentModel model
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
