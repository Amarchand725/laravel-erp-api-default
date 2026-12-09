<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ESignTemplateResource;
use App\Models\ESignTemplate;
use App\Repositories\Contracts\ESignTemplateRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ESignTemplateRepository extends BaseRepository implements ESignTemplateRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(ESignTemplate $model)
    {
        parent::__construct($model, ESignTemplateResource::class);
    }

    /**
     * Get search callback for Issue model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('title', 'like', "%{$search}%");
        };
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}