<?php

namespace App\Repositories\Eloquents;

use App\Models\AttributeType;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Resources\AttributeTypeResource;
use App\Repositories\Contracts\AttributeTypeRepositoryContract;

class AttributeTypeRepository extends BaseRepository implements AttributeTypeRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(AttributeType $model)
    {
        parent::__construct($model, AttributeTypeResource::class);
    }

    /**
     * Get search callback for AttributeType model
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
