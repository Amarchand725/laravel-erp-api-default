<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\ModelTrait;
use App\Models\Traits\LogsModelActivity;

class DbaOwner extends Model
{
    use ModelTrait, LogsModelActivity;

     protected $fillable = [
        'dba_id',
        'full_name',
        'email',
        'number',
        'ssn',
        'ownership_percentage',
        'designation',
        'doj',
        'address',
        'city',
        'state',
        'zip',
        'license_no',
        'license_expiry_date',
        'license_state',
        'is_manager',
        'is_authorized',
        'bankrupt',
        'bankrupt_date',
        'owners_terminated_bankcards',
    ];

    public function dba(){
        return $this->hasOne(Dba::class, 'id');
    }
}
