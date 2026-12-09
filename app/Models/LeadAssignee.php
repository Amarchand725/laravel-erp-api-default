<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\ModelTrait;

class LeadAssignee extends Model
{
    use ModelTrait;
    
    protected $fillable = ['assignee_id', 'lead_id', 'role_id', 'assigned_by'];

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function logEntityStatus(){
        return $this->belongsTo(LogEntityStatus::class, 'log_entity_status_id');
    }
}