<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Model;

interface AttachmentRepositoryContract extends BaseRepositoryContract {
    public function statusModel(Model $model, array $payload);
}
