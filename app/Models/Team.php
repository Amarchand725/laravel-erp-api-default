<?php

namespace App\Models;

use App\Enum\TeamRoleEnum;
use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\NotifiesUsers;

class Team extends Model
{
    use ModelTrait, SoftDeletes, NotifiesUsers;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'status_id'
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

    public function members()
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public function salesLead()
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->wherePivot('role', TeamRoleEnum::LEAD->value);
    }
}