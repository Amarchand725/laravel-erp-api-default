<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttributeValue extends Model
{
     use ModelTrait,SoftDeletes;

    protected $fillable = [
        'dba_id',
        'attribute_id',
        'value',
        
    ];



    protected $hidden = [
        'updated_at',
        'deleted_at'
    ];
}
