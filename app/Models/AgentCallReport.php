<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\SoftDeletes;

class AgentCallReport extends Model
{
    use ModelTrait, SoftDeletes;

    protected $fillable = [
        "user_id",
        "dialed_from_assigned_number_id",
        "no_of_dials",
        "answered_calls",
        "interested_leads",
        "call_duration",
        "report_date",
    ];

    public function assignedNumber(){
        return $this->belongsTo(AgentAssignedNumber::class,"dialed_from_assigned_number_id","id");
    }

    public function agent(){
        return $this->belongsTo(User::class,"user_id","id");
    }
}
