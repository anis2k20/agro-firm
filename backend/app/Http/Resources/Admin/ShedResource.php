<?php

namespace App\Http\Resources\Admin;

use App\Models\Shed;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Edit-page whitelist for a Shed. Only reachable by roles holding
 * `sheds.update` (route middleware + ShedPolicy@update).
 *
 * @property Shed $resource
 */
class ShedResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $shed = $this->resource;

        return [
            'id' => $shed->id,
            'name' => $shed->name,
            'species_category' => $shed->species_category?->value,
            'capacity' => $shed->capacity,
            'notes' => $shed->notes,
        ];
    }
}
