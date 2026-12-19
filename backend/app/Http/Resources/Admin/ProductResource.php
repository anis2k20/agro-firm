<?php

namespace App\Http\Resources\Admin;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Edit-page whitelist for a Product. Only reachable by roles holding
 * `products.update` (route middleware + ProductPolicy@update).
 *
 * @property Product $resource
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product = $this->resource;
        $lines = [];

        foreach ($product->unit_options ?? [] as $option) {
            $lines[] = ($option['unit'] ?? '').','.($option['factor'] ?? '');
        }

        return [
            'id' => $product->id,
            'name_bn' => $product->name_bn,
            'name_en' => $product->name_en,
            'kind' => $product->kind?->value,
            'stock_mode' => $product->stock_mode?->value,
            'base_unit' => $product->base_unit?->value,
            'unit_options' => implode("\n", $lines),
            'default_price' => $product->default_price,
            'portal_visibility' => $product->portal_visibility?->value,
            'is_active' => $product->is_active,
        ];
    }
}
