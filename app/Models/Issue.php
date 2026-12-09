<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\NotifiesUsers;

class Issue extends Model
{
    use ModelTrait, SoftDeletes, NotifiesUsers;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'model_type', 
        'model_id',
        'assignee_id',
        'title',
        'description',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'updated_at',
        'deleted_at'
    ];

    // Polymorphic relation to any entity
    public function model()
    {
        return $this->morphTo();
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function lastIssueLog()
    {
        return $this->hasOne(IssueLog::class, 'issue_id', 'id')
                    ->latestOfMany('created_at'); // gets the latest log by created_at
    }

    public function issueLogs()
    {
        return $this->hasMany(IssueLog::class, 'issue_id', 'id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'model_id');
    }
}