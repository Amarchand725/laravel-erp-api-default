<?php

namespace App\Models;

use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\NotifiesUsers;

class Lead extends Model
{
    use ModelTrait, SoftDeletes, LogsModelActivity, NotifiesUsers;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'import_business_id',
        'source_id',
        'brand_id',
        'country_id',
        'team_id',
        'dba_name',
        'name',
        'email',
        'phone',
        'address',
        'description',
        'created_at',
        'updated_at'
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
        static::deleting(function (Lead $lead) {

            // Morph relationships
            $lead->attachments()->delete();

            // Has One / Has Many
            $lead->customer()->delete();
            $lead->meetings()->delete();
            $lead->dba()->delete();
            $lead->shareableLink()->delete();

            // Direct tables
            LeadQCLog::where('lead_id', $lead->id)->delete();

            // If meeting() is actually belongsTo, don't delete it here.
        });
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function assignees()
    {
        return $this->morphToMany(User::class, 'model', 'entity_relationships');
    }

    public function leadAssignees()
    {
        return $this->belongsToMany(User::class, 'lead_assignees', 'lead_id', 'assignee_id');
    }

    public function latestAssignees()
    {
        return $this->hasMany(LeadAssignee::class, 'lead_id')
            ->whereIn('log_id', function ($q) {
                $q->selectRaw('MAX(log_id)')
                ->from('lead_assignees as la2')
                ->whereColumn('la2.lead_id', 'lead_assignees.lead_id');
            });
    }

    public function statusLogs()
    {
        return $this->morphMany(LogEntityStatus::class, 'model')
            ->orderByDesc('created_at');
    }

    public function lastStatusLog()
    {
        return $this->morphOne(LogEntityStatus::class, 'model')->latestOfMany();
    }
    
    public function source()
    {
        return $this->belongsTo(Source::class, 'source_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function customer()
    {
        return $this->hasOne(Customer::class, 'lead_id', 'id');
    }

    public function meeting()
    {
        return $this->belongsTo(Meeting::class, 'lead_id');
    }

    public function meetings()
    {
        return $this->hasMany(Meeting::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'model');
    }

    public function dba(){
        return $this->hasOne(Dba::class, 'lead_id', 'id');
    }

    public function issue()
    {
        return $this->morphOne(Issue::class, 'model')->latestOfMany();
    }

    public function team()
    {
        return $this->belongsTo(Team::class, 'team_id');
    }

    public function shareableLink()
    {
        return $this->hasOne(ShareableLink::class, 'lead_id');
    }
    public function leadQCLog()
    {
        return $this->hasOne(LeadQCLog::class, 'lead_id')
            ->latestOfMany('id'); // OR created_at
    }

    public function importBusiness()
    {
        return $this->belongsTo(ImportBusiness::class);
    }

    public function offerServices()
    {
        return $this->hasMany(OfferService::class);
    }
}
