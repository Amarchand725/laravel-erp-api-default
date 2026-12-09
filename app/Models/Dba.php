<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\LogsModelActivity;
use App\Traits\NotifiesUsers;

class Dba extends Model
{
    use ModelTrait, SoftDeletes, LogsModelActivity, NotifiesUsers;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'lead_id',
        'state_id',
        'legal_info_id',
        'status_id',
        'status',
        'type',
        'name',
        'email',
        'phone',
        'fax_phone',
        'address',
        'city',
        'zip',
        'ssn',
        'ein',
        'submission_date',
        'monthly_volume',
        'monthly_lease',
        'is_bundled',
        'processing_offered',
        'highest_ticket',
        'average_ticket',
        'fns_number_for_ebt',
        'google_map_presence',
        'terms_accepted',
        'additional_note',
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

    protected static function booted()
    {
        static::creating(function ($dba) {
            if (empty($dba->status_id)) {
                $statusName = $dba->type === 'sales' ? 'sales-pending' : 'under-writing';

                $dba->status_id = Status::where('model', 'Dba')
                    ->where('name', $statusName)
                    ->value('id');
            }
        });
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    // public function legalInformation()
    // {
    //     return $this->belongsTo(Dba::class, 'legal_info_id');
    // }
    public function legalInformation()
    {
        return $this->hasOne(Dba::class, 'legal_info_id');
    }

    public function merchant()
    {
        return $this->hasOne(Merchant::class, 'dba_id', 'id');
    }
    
    public function bankAccount()
    {
        return $this->hasOne(BankAccount::class, 'dba_id', 'id');
    }
    
    public function dbaOwners()
    {
        return $this->hasMany(DbaOwner::class, 'dba_id', 'id');
    }

    public function attributes()
    {
        return $this->belongsToMany(Attribute::class, 'attribute_values', 'dba_id', 'attribute_id')
               ->withPivot('value')->withTimestamps();
    }

    public function equipments()
    {
        return $this->hasMany(Equipment::class, 'dba_id', 'id');
    }

    public function state(){
        return $this->hasOne(State::class,'id','state_id');
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'model');
    }

    public function processStatus()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public function users()
    {
        return $this->morphToMany(User::class, 'model', 'entity_relationships');
    }

    public function getUserAttribute()
    {
        return $this->users()->first();
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function statusLogs()
    {
        return $this->morphMany(LogEntityStatus::class, 'model');
    }

    public function lastStatusLog()
    {
        return $this->morphOne(LogEntityStatus::class, 'model')->latestOfMany();
    }
}