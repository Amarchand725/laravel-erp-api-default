<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ActivityLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */

    public function toArray($request)
    {
        $subject = $this->subject;

        $attributes = $this->properties['attributes'] ?? [];

        $oldValues = $this->properties['old'] ?? [];

        if ($subject) {
            $attributes = $this->resolveAttributes($subject, $attributes);
            if(isset($attributes['created_at'])){
                $attributes['created_at'] = date('Y-m-d h:i A', strtotime($attributes['created_at']));
            }
            if(isset($attributes['updated_at'])){
                $attributes['updated_at'] = date('Y-m-d h:i A', strtotime($attributes['updated_at']));
            }
            if(isset($attributes['password'])){
                $attributes['password'] = 'Password Changed';
            }
        }

        return [
            'id' => $this->id,
            'log_name' => $this->log_name,
            'event' => $this->event,
            'subject_type' => $this->subject_type,
            'description' => $this->description,
            'causer' => $this->causer ? [
                'id' => $this->causer->id,
                'name' => $this->causer->name,
            ] : NULL,
            'subject' => $subject ? [
                'id'   => $subject->id,
                'type' => $subject->model_type ?? $subject->business_type ?? $subject->bank_name ?? null,
                'name' => $subject->full_name ?? $subject->name ?? $subject->title ?? $subject->model->name ?? $subject->business_name ?? null,
            ] : NULL,
            'properties' => [
                'old_values' => $oldValues,
                'attributes' => $attributes,
            ],
            'created_at' => $this->created_at->format(DATE_FORMAT),
            'time_ago' => $this->created_at->diffForHumans(),
        ];
    }

    protected function resolveAttributes($subject, $attributes)
    {
        foreach ($attributes as $key => $value) {

            // Process only foreign keys with non-null values
            if (!str_ends_with($key, '_id') || !$value) {
                continue;
            }

            // Remove "_id" and convert to camelCase
            $relationKey = str_replace('_id', '', $key);
            $relation = Str::camel($relationKey);

            // Check whether the relationship exists
            if (method_exists($subject, $relation)) {
                $related = $subject->$relation;

                if ($related) {
                    $attributes[$relation] = [
                        'id' => $related->id,
                        'name' => $related->name
                            ?? $related->title
                            ?? $related->full_name
                            ?? null,
                    ];
                }

                // Remove the original foreign key
                unset($attributes[$key]);
            }
        }

        return $attributes;
    }
}
