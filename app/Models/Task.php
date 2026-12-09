<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\NotifiesUsers;

class Task extends Model
{
    use ModelTrait, SoftDeletes, NotifiesUsers;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'status_id',
        'responsible_id',
        'lead_id',
        'service_id',
        'parent_id',
        'save_as_template',
        'reference_code',
        'title',
        'priority',
        'deadline',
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

    protected $casts = [
        'deadline' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($task) {

            if (!empty($task->reference_code)) {
                return;
            }

            do {
                $code = random_int(100000, 999999);
            } while (self::where('reference_code', $code)->exists());

            $task->reference_code = $code;
        });
    }

    public function getAttachmentsAttribute()
    {
        return $this->comments
            ->flatMap->attachments
            ->sortByDesc('created_at')
            ->values();
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }
    
    public function responsible()
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }
    
    public function logs()
    {
        return $this->hasMany(TaskLog::class, 'task_id');
    }

    public function assignees()
    {
        return $this->belongsToMany(User::class, 'task_users', 'task_id', 'user_id')
            ->withPivot('role')
            ->wherePivot('role', 'assignee')
            ->withTimestamps();
    }

    public function observers()
    {
        return $this->belongsToMany(User::class, 'task_users', 'task_id', 'user_id')
            ->withPivot('role')
            ->wherePivot('role', 'observer')
            ->withTimestamps();
    }

    public function comments()
    {
        return $this->hasMany(TaskComment::class, 'task_id')
            ->latest();
    }
}