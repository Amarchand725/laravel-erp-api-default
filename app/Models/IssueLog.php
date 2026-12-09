<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\ModelTrait;

class IssueLog extends Model
{
    use ModelTrait;

    protected $fillable = [
        'issue_id',
        'assignee_id',
        'status_id',
        'note',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->status_id)) {
                $model->status_id = Status::where('model', 'Issue')
                    ->where('name', 'Pending')
                    ->value('id');
            }
        });
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class);
    }
}
