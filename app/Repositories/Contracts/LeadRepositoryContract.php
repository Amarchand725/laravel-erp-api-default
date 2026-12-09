<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Model;

interface LeadRepositoryContract extends BaseRepositoryContract
{
    public function updateStatus(Model $model, array $payload);
    public function customerFormDataModel(Model $model, array $payload);
}