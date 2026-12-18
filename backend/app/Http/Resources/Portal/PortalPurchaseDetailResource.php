<?php

namespace App\Http\Resources\Portal;

use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Sale $resource
 */
class PortalPurchaseDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $base = (new PortalPurchaseResource($this->resource))->toArray($request);

        $items = $this->resource->items
            ->map(fn ($item): array => (new PortalSaleItemResource($item))->toArray($request))
            ->values()
            ->all();

        $payments = $this->resource->payments
            ->map(fn ($payment): array => (new PortalSalePaymentResource($payment))->toArray($request))
            ->values()
            ->all();

        return array_merge($base, [
            'items' => $items,
            'payments' => $payments,
        ]);
    }
}
