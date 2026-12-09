<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\MerchantServiceProviderResource;
use App\Models\MerchantServiceProvider;
use App\Repositories\Contracts\MerchantServiceProviderRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class MerchantServiceProviderRepository extends BaseRepository implements MerchantServiceProviderRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(MerchantServiceProvider $model)
    {
        parent::__construct($model, MerchantServiceProviderResource::class);
    }

    /**
     * Get search callback for MerchantServiceProvider model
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