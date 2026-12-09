<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Status extends Model
{
    use ModelTrait,SoftDeletes;

    protected $fillable = [
        'model',
        'name',
        'color',
        'icon',
    ];

    protected $hidden = [
        'updated_at',
        'deleted_at'
    ];

    public function dbas(){
        return $this->hasMany(Dba::class,'status_id')->where('legal_info_id', null);
    }
}