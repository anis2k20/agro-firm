<?php

namespace App\Http\Resources\Portal;

use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Sale $resource
 */
class PortalPurchaseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->resource->status;

        return [
            'id' => (int) $this->resource->getKey(),
            'invoice_no' => $this->resource->invoice_no,
            'sold_on' => $this->resource->sold_on?->toDateString(),
            'total' => (string) $this->resource->total,
            'paid_total' => (string) $this->resource->paid_total,
            'due_amount' => (string) $this->resource->due_amount,
            'status' => $status instanceof \BackedEnum ? (string) $status->value : (string) $status,
        ];
    }
}
