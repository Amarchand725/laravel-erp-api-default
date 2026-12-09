<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ShareableLinkResource;
use App\Models\ShareableLink;
use Illuminate\Database\Eloquent\Model;
use App\Repositories\Contracts\ShareableLinkRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ShareableLinkRepository extends BaseRepository implements ShareableLinkRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(ShareableLink $model)
    {
        parent::__construct($model, ShareableLinkResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model->make();
        $model->toFill($payload);
        $model->save();

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['assign_to_id']);
        $model->save();

        if (!empty($payload['assign_to_id'])) {
            $model->assignees()->sync([$payload['assign_to_id']]);
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    /**
     * Get search callback for ShareableLink model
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