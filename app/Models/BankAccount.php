<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\SoftDeletes;   
use App\Models\Traits\LogsModelActivity;

class BankAccount extends Model
{
    use ModelTrait, SoftDeletes, LogsModelActivity;
    
     protected $fillable = [
        'dba_id',
        'bank_name',
        'title',
        'full_name',
        'account_owner',
        'bussiness_name',
        'account_type',
        'routing_number',
        'account_number',
        'fee_deduct_other',
        'present_transaction',
        'moto_transaction',
        'ecom_transaction',
    ];

    public function dba(){
        return $this->hasOne(Dba::class, 'id');
    }
}
