<?php

namespace App\Modules\Supplier\Http;

use App\Modules\Supplier\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Supplier */
class SupplierResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'city' => $this->city,
            'state' => $this->state,
            'neighborhood' => $this->neighborhood,
            'contact_type' => $this->contact_type,
            'official_contact' => $this->official_contact,
            'status' => $this->status,
            'authorization_status' => $this->authorization_status,
            'authorization_expired' => $this->authorizationHasExpired(),
            'authorized_at' => $this->authorized_at?->toISOString(),
            'authorization_expires_at' => $this->authorization_expires_at?->toISOString(),
            'verified_at' => $this->verified_at?->toISOString(),
        ];
    }
}
