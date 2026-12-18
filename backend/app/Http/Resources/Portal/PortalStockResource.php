<?php

namespace App\Http\Resources\Portal;

use App\Enums\PortalVisibility;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Product $resource
 */
class PortalStockResource extends JsonResource
{
    public function __construct(Product $product, private readonly string $quantity)
    {
        parent::__construct($product);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $product = $this->resource;
        $locale = app()->getLocale();
        $visibility = $product->portal_visibility instanceof PortalVisibility
            ? $product->portal_visibility
            : PortalVisibility::from((string) $product->portal_visibility);

        $data = [
            'product_name' => $locale === 'bn' ? $product->name_bn : $product->name_en,
            'unit' => $product->base_unit instanceof \BackedEnum
                ? (string) $product->base_unit->value
                : (string) $product->base_unit,
            'price' => (string) $product->default_price,
        ];

        if ($visibility === PortalVisibility::Quantity) {
            $data['available'] = $this->numericQuantity($this->quantity);
        } else {
            $data['available'] = bccomp($this->quantity, '0', 3) > 0;
        }

        return $data;
    }

    private function numericQuantity(string $quantity): int|float
    {
        return $quantity + 0;
    }
}
