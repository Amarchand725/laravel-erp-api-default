<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Unset role permissions relation since we've already merged them
        if ($this->resource->relationLoaded('roles')) {
            // We need to unset the permissions relation on each role
            foreach ($this->resource->roles as $role) {
                $role->unsetRelation('permissions');
            }
        }

        $token = $this->additional['token'] ?? null;
        $permissions = $this->additional['permissions'] ?? null;
        $devices = $this->additional['devices'] ?? null;
        $guardName = $this->additional['guardName'] ?? null;

        return [
            "id" => $this->uuid,
            'lead_id' => $this->lead_id ?? null,
            "username" => $this->username,
            "name" => $this->name,
            'sudo_name' => $this->sudo_name,
            "email" => $this->email,
            "gender" => $this->gender,
            "dob" => $this->dob,
            "phone" => $this->phone,
            "is_first_login" => $this->is_first_login==1 ? true : false,
            'guard_name' => $this->when($guardName, $guardName),
            "two_factor_enabled" => $this->two_factor_secret ? true : false,
            "enable_notification" => $this->notification ? true : false,
            "email_verified_at" => $this->email_verified_at?->format(DATE_FORMAT),
            "phone_verified_at" => $this->phone_verified_at?->format(DATE_FORMAT),
            "created_at" => $this->created_at->format(DATE_FORMAT),
            'deleted_at' => $this->deleted_at?->format(DATE_FORMAT),
            "access_token" => $this->when($token,$token),
            "devices" => $this->when($devices,$devices),
            'avatar' => $this->whenLoaded('avatar', fn() => AttachmentResource::make($this->avatar)),
            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'permissions' => $this->when($permissions !== null, function () use($permissions){
                return PermissionResource::collection($permissions);
            }),
            'roles' => RoleResource::collection($this->whenLoaded('roles')),
            'assigned_numbers' => AssignedNumberResource::collection($this->whenLoaded('assignedNumbers')),
        ];
    }

}
