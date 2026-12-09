<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Model;

interface IssueRepositoryContract extends BaseRepositoryContract
{
    public function updateStatus(Model $model, array $payload);
}