<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ImportBusinessFileResource;
use App\Models\ImportBusinessFile;
use App\Repositories\Contracts\ImportBusinessFileRepositoryContract;
use Illuminate\Database\Eloquent\Builder;

class ImportBusinessFileRepository extends BaseRepository implements ImportBusinessFileRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(ImportBusinessFile $model)
    {
        parent::__construct($model, ImportBusinessFileResource::class);
    }

    /**
     * Get search callback for ImportBusinessFile model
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