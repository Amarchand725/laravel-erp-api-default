<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Repositories\Contracts\ServiceRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ServiceRepository extends BaseRepository implements ServiceRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(Service $model)
    {
        parent::__construct($model, ServiceResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload);
        $model->save();

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for Service model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('name', 'like','%'. $search .'%')
                ->orWhere('description', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}