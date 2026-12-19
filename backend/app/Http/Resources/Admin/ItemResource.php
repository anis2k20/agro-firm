<?php

namespace App\Http\Resources\Admin;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Edit-page whitelist for an Item. Only reachable by roles holding
 * `items.update` (route middleware + ItemPolicy@update).
 *
 * @property Item $resource
 */
class ItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $item = $this->resource;

        return [
            'id' => $item->id,
            'type' => $item->type?->value,
            'name_bn' => $item->name_bn,
            'name_en' => $item->name_en,
            'unit' => $item->unit?->value,
            'reorder_level' => $item->reorder_level,
            'default_withdrawal_days' => $item->default_withdrawal_days,
            'is_active' => $item->is_active,
        ];
    }
}
