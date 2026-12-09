<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\ModelTrait;

class AgentAssignedNumber extends Model
{
    use ModelTrait;

    protected $fillable = ["user_id","status_id","phone_number","country_code","label"];
}
