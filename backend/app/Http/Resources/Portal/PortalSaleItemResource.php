<?php

namespace App\Http\Resources\Portal;

use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property SaleItem $resource
 */
class PortalSaleItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product = $this->resource->product;
        $locale = app()->getLocale();
        $productName = $product === null
            ? ''
            : ($locale === 'bn' ? $product->name_bn : $product->name_en);

        return [
            'product_name' => $productName,
            'quantity' => (string) $this->resource->entered_qty,
            'unit' => (string) $this->resource->entered_unit,
            'unit_price' => (string) $this->resource->unit_price,
            'net_total' => (string) $this->resource->net_total,
        ];
    }
}
