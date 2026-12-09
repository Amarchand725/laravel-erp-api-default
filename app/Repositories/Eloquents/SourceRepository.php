<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\SourceResource;
use App\Models\Source;
use App\Repositories\Contracts\SourceRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class SourceRepository extends BaseRepository implements SourceRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Source $model)
    {
        parent::__construct($model, SourceResource::class);
    }

    /**
     * Get search callback for Source model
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