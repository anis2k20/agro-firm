<?php

namespace App\Http\Resources\Admin;

use App\Models\Species;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Edit-page whitelist for a Species. Only reachable by roles holding
 * `species.update` (route middleware + SpeciesPolicy@update).
 *
 * @property Species $resource
 */
class SpeciesResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $species = $this->resource;

        return [
            'id' => $species->id,
            'name_bn' => $species->name_bn,
            'name_en' => $species->name_en,
            'category' => $species->category?->value,
            'tracking_mode' => $species->tracking_mode?->value,
        ];
    }
}
