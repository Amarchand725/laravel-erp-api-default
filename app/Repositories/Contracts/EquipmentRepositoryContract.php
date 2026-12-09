<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Model;

interface EquipmentRepositoryContract extends BaseRepositoryContract
{
    public function storeStatus(Model $model, array $payload);
    public function fetchMerchantEquipment(Model $model, array $payload);
}