<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\LogsModelActivity;
use App\Traits\NotifiesUsers;

class Attachment extends Model
{
    use ModelTrait,SoftDeletes,HasFactory, LogsModelActivity, NotifiesUsers;
    const IMAGE_RESIZES =
    [
        'icon' => 50,
        'mi' => 100,
        'xs' => 250,
        'sm' => 720,
    ];
    const UPLOAD_ORIGINAL = false;

    protected $fillable = [
        'model_id',
        'model_type',
        'md5',
        'title',
        'type',
        'comment',
        'path',
        'width',
        'height',
        'orientation',
        'status',
    ];

    protected $hidden = [
        'updated_at',
        'deleted_at'
    ];

    public function model()
    {
        return $this->morphTo();
    }

    public function lead(){
        return $this->hasOne(Lead::class, 'id', 'model_id');
    }
}
