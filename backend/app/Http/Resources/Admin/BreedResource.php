<?php

namespace App\Http\Resources\Admin;

use App\Models\Breed;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Edit-page whitelist for a Breed. Only reachable by roles holding
 * `breeds.update` (route middleware + BreedPolicy@update).
 *
 * @property Breed $resource
 */
class BreedResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $breed = $this->resource;

        return [
            'id' => $breed->id,
            'species_id' => $breed->species_id,
            'name_bn' => $breed->name_bn,
            'name_en' => $breed->name_en,
        ];
    }
}
