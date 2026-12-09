<?php

namespace App\Models;

use App\Models\Traits\LogsModelActivity;
use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\ModelTrait;

class LogEntityStatus extends Model
{
    use ModelTrait, LogsModelActivity; 

    protected $fillable = [
        'status_id',
        'model_type', 
        'model_id',
        'assignee_id',
        'meeting_id',
        'date',
        'description',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->status_id)) {
                $model->status_id = Status::where('model', 'Lead')
                    ->where('name', 'New Lead')
                    ->value('id');
            }
        });
    }

    // Polymorphic relation to any entity
    public function model()
    {
        return $this->morphTo();
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class);
    }

    public function leadAssignees(){
        return $this->hasMany(LeadAssignee::class, 'log_entity_status_id', 'id');
    }

    public function latestLeadAssignee()
    {
        return $this->hasOne(LeadAssignee::class, 'log_entity_status_id')
            ->latestOfMany();
    }
}
