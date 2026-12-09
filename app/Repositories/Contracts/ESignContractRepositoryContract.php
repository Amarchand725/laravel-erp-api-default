<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Model;

interface ESignContractRepositoryContract extends BaseRepositoryContract
{
    public function resendSignRequest(Model $contract, array $payload);
    public function pdfPreview(Model $model);
}