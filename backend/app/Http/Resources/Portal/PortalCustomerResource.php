<?php

namespace App\Http\Resources\Portal;

use App\Models\CustomerAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CustomerAccount $resource
 */
class PortalCustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->resource->customer?->name,
            'phone' => $this->resource->phone,
        ];
    }
}
