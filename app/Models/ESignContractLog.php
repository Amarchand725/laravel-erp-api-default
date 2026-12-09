<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\ModelTrait;

class ESignContractLog extends Model
{
    use ModelTrait;
    protected $fillable = [
        'e_sign_contract_id',
        'status',
        'signed_at',
        'expires_at',
        'sign_page_url',
        'contract_pdf_url',
        'payload',
    ];

    protected $casts = [
        'signed_at'  => 'datetime',
        'expires_at' => 'datetime',
        'payload' => 'array',
    ];

    public function contract()
    {
        return $this->belongsTo(ESignContract::class, 'e_sign_contract_id');
    }
}
