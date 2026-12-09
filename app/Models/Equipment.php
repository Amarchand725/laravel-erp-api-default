<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\LogsModelActivity;

class Equipment extends Model
{
use ModelTrait, SoftDeletes, LogsModelActivity;

    protected $table = 'equipment';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'dba_id',
        'equipment_type_id',
        'manufacturer_id',
        'equipment_model_id',
        'lease_id',
        'merchant_service_provider_id',
        'sku_number',
        'add_terminal',
        'add_gateway',
        'tracking_id',
        'tracking_status_id',
        'activation_status_id',
        'note',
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

    public function equipmentType(){
        return $this->belongsTo(EquipmentType::class);
    }

    public function manufacturer(){
        return $this->belongsTo(Manufacturer::class);
    }
    
    public function equipmentModel(){
        return $this->belongsTo(EquipmentModel::class);
    }
    public function equipmentLogs(){
        return $this->hasMany(EquipmentLog::class, 'equipment_id', 'id');
    }

    public function equipmentLastLog()
    {
        return $this->hasOne(EquipmentLog::class, 'equipment_id', 'id')->latestOfMany();
    }
    
    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function dba()
    {
        return $this->belongsTo(Dba::class, 'dba_id', 'id');
    }

    public function lease()
    {
        return $this->belongsTo(Lease::class, 'lease_id', 'id');
    }

    public function merchantServiceProvider()
    {
        return $this->belongsTo(MerchantServiceProvider::class, 'merchant_service_provider_id', 'id');
    }
}