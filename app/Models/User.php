<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Traits\LogsModelActivity;
use Lab404\Impersonate\Models\Impersonate;
use Str;

class User extends Authenticatable
{
    use Impersonate, HasApiTokens, Notifiable, ModelTrait, HasFactory, HasRoles,SoftDeletes, LogsModelActivity;

    /**
     * The guard name for permissions.
     *
     * @var string
     */
    protected $guard_name = 'user';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'onesignal_player_id',
        'username',
        'name',
        'sudo_name',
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
        'two_factor_secret',
        'two_factor_recovery_codes',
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

            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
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

    public function teams()
    {
        return $this->belongsToMany(Team::class)
            ->withPivot('role');
    }

    public function applications()
    {
        return $this->morphedByMany(
            Dba::class,
            'model',
            'entity_relationships'
        );
    }

    public function assignedLeads()
    {
        return $this->morphedByMany(
            Lead::class,
            'model',
            'entity_relationships'
        );
    }

    public function meetings()
    {
        return $this->belongsToMany(Meeting::class, 'meeting_users', 'user_id', 'meeting_id');
    }

    public function assignedNumbers()
    {
        return $this->hasMany(AgentAssignedNumber::class,'user_id');
    }

    //can access only ['Admin', 'Administrator', 'HOS(Head of sale)'] impersonate user.
    public function canImpersonate(): bool
    {
        // Check if the user has the 'admin' role or any other criteria
        return $this->hasAnyRole(['Admin', 'Administrator', 'HOS(Head of sale)']);
    }

    public function receivesBroadcastNotificationsOn(): string
    {
        return 'App.Models.User.' . $this->uuid;
    }
}
