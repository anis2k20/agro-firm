<?php

namespace App\Http\Resources\Admin;

use App\Models\Pond;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Edit-page whitelist for a Pond. Only reachable by roles holding
 * `ponds.update` (route middleware + PondPolicy@update).
 *
 * @property Pond $resource
 */
class PondResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $pond = $this->resource;

        return [
            'id' => $pond->id,
            'name' => $pond->name,
            'area_decimal' => $pond->area_decimal,
            'depth_ft' => $pond->depth_ft,
            'is_active' => $pond->is_active,
            'notes' => $pond->notes,
        ];
    }
}
