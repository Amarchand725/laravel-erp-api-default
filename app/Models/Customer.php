<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Traits\LogsModelActivity;
use Lab404\Impersonate\Models\Impersonate;
use Illuminate\Foundation\Auth\User as Authenticatable;

use Str;

class Customer extends Authenticatable
{
    use Impersonate, HasApiTokens, Notifiable, ModelTrait, HasFactory, HasRoles,SoftDeletes, LogsModelActivity;

    /**
     * The guard name for permissions.
     *
     * @var string
     */
    protected $guard = 'customer';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'onesignal_player_id',
        'username',
        'name',
        'email',
        'is_subscribed',
        'password',
        'avatar_id',
        'gender',
        'dob',
        'phone',
        'two_factor',
        'notification',
        'status_id',
        'lead_id', 
        'unsubscribe_token'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted()
    {
        static::creating(function ($user) {
            if (empty($user->status_id)) {
                $user->status_id = Status::where('model', 'User')
                    ->where('name', 'active')
                    ->value('id');
            }

            if (empty($user->unsubscribe_token)) {
                $user->unsubscribe_token = Str::random(64);
            }
        });

    }

    public function otpTokens()
    {
        return $this->morphMany(OtpToken::class, 'model');
    }

    public function avatar()
    {
        return $this->belongsTo(Attachment::class, 'avatar_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public function applications()
    {
        return $this->morphedByMany(
            Dba::class,
            'model',
            'entity_relationships'
        );
    }

    public function receivesBroadcastNotificationsOn(): string
    {
        return 'App.Models.User.' . $this->uuid;
    }
}