<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\LogsModelActivity;

class Merchant extends Model
{
    use ModelTrait, SoftDeletes, LogsModelActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'dba_id',
        'federal_tax_id',
        'no_locations',
        'business_years',
        'business_months',
        'ownership_type',
        'business_category',
        'avg_month_sales',
        'business_type',
        'business_name',
        'mid_number',
        'business_description',
        'return_policy',
        'website',
        'delivery_days',
        'fees_category',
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

    public function dba(){
        return $this->hasOne(Dba::class, 'id');
    }
}