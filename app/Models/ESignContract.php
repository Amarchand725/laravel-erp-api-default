<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;

class ESignContract extends Model
{
    use ModelTrait;
    protected $fillable = [
        'lead_id',
        'template_id',
        'contract_api_id',
        'signer_api_id',
        'signer_fields',
        'sent_object',
    ];

    protected $casts = [
        'signer_fields' => 'array',
        'payload'       => 'array',
    ];

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function eSignContractLogs()
    {
        return $this->hasMany(ESignContractLog::class, 'e_sign_contract_id');
    }

    public function latestESignContractLog()
    {
        return $this->hasOne(ESignContractLog::class, 'e_sign_contract_id')->latestOfMany();
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function eSignTemplate()
    {
        return $this->belongsTo(ESignTemplate::class, 'template_id');
    }
}
