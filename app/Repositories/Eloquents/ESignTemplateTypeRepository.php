<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ESignTemplateTypeResource;
use App\Models\ESignTemplateType;
use App\Repositories\Contracts\ESignTemplateTypeRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ESignTemplateTypeRepository extends BaseRepository implements ESignTemplateTypeRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(ESignTemplateType $model)
    {
        parent::__construct($model, ESignTemplateTypeResource::class);
    }

    /**
     * Get search callback for ESignTemplateType model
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