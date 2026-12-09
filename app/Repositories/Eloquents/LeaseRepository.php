<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\LeaseResource;
use App\Models\Lease;
use App\Repositories\Contracts\LeaseRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class LeaseRepository extends BaseRepository implements LeaseRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Lease $model)
    {
        parent::__construct($model, LeaseResource::class);
    }

    /**
     * Get search callback for Lease model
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