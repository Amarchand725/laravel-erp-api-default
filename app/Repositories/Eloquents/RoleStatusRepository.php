<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\RoleStatusResource;
use App\Models\RoleStatus;
use App\Repositories\Contracts\RoleStatusRepositoryContract;

class RoleStatusRepository extends BaseRepository implements RoleStatusRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(RoleStatus $model)
    {
        parent::__construct($model, RoleStatusResource::class);
    }

    /**
     * Get search callback for RoleStatus model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function($query, $search) {
            $query->where('name', 'like', "%{$search}%");
        };
    }
}