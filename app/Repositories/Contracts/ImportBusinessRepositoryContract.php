<?php

namespace App\Repositories\Contracts;
use Illuminate\Database\Eloquent\Model;

interface ImportBusinessRepositoryContract extends BaseRepositoryContract
{
    public function updateStatusModel(Model $model, array $payload);
    public function assignDialingBusinessModel(Model $model, array $payload);
}