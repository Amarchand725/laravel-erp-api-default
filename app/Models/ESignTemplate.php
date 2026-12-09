<?php

namespace App\Models;

use App\Models\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;

class ESignTemplate extends Model
{
    use ModelTrait;

    protected $fillable = [
        'e_sign_template_type_id',
        'template_id',
        'title',
        'is_default',
        'personal_payload',
        'placeholder_fields',
        'signer_fields',
        'payload',
    ];

    protected $casts = [
        'personal_payload' => 'array',
        'placeholder_fields' => 'array',
        'payload' => 'array',
    ];

    /**
     * Accessor for the "placeholder_fields" column.
     * Handles three possible DB formats: array (already decoded),
     * PHP serialized string (old data), or JSON string (new data).
     */
    public function getPlaceholderFieldsAttribute($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (empty($value)) {
            return [];
        }

        // Try PHP unserialize (old format)
        $unserialized = @unserialize($value);
        if ($unserialized !== false) {
            return (array) $unserialized;
        }

        // Try JSON (new format)
        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return (array) $decoded;
        }

        return [];
    }

    /**
     * Accessor for the "signer_fields" column.
     * Handles array, PHP serialized string, and JSON string formats.
     */
    public function getSignerFieldsAttribute($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (empty($value)) {
            return [];
        }

        $unserialized = @unserialize($value);
        if ($unserialized !== false) {
            return (array) $unserialized;
        }

        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return (array) $decoded;
        }

        return [];
    }

    public function getRelatedBrandNamesAttribute()
    {
        return $this->brands->pluck('brand_name')->implode(', ');
    }

    public function templateType(){
        return $this->hasOne(ESignTemplateType::class,'id','template_type');
    }

    public function contract()
    {
        return $this->hasOne(ESignContract::class, 'template_id');
    }
}
