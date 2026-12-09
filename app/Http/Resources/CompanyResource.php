<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            "id" => $this->uuid,
            "name" => $this->name,
            "slug" => $this->slug,
            "email" => $this->email,
            "email_forward" => $this->email_forward,
            "phone" => $this->phone,
            "address" => $this->address,
            "invoice_url" => $this->invoice_url,
            "created_at" => $this->created_at?->format(DATE_FORMAT),

            'logo' => $this->whenLoaded('companyLogo', fn() => AttachmentResource::make($this->companyLogo)),
            'author' => $this->whenLoaded('author', fn() => UserResource::make($this->author)),
            'status' => $this->whenLoaded('status', fn() => StatusResource::make($this->status)),
            'currency' => $this->whenLoaded('currency', fn() => CurrencyResource::make($this->currency)),
        ];
    }
}