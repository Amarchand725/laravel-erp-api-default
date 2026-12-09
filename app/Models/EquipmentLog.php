<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;

class EquipmentLog extends Model
{
    use ModelTrait;
    
    protected $fillable = [
        'author_id',
        'equipment_id',
        'status_id',
        'note',
        'created_at',
        'updated_at'
    ];

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public function activationStatus()
    {
        return $this->belongsTo(Status::class, 'activation_status_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
