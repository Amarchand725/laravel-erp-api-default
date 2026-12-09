<?php

namespace App\Repositories\Eloquents;

use App\Models\Country;
use App\Http\Resources\CountryResource;
use Illuminate\Database\Eloquent\Builder;
use App\Repositories\Contracts\CountryRepositoryContract;

class CountryRepository extends BaseRepository implements CountryRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */

    public function __construct(Country $model)
    {
        parent::__construct($model, CountryResource::class);
    }

    /**
     * Get search callback for Country model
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
