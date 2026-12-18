<?php

namespace App\Http\Resources\Portal;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Payment $resource
 */
class PortalPaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $method = $this->resource->method;
        $type = $this->resource->type;

        return [
            'id' => (int) $this->resource->getKey(),
            'invoice_no' => $this->resource->sale?->invoice_no,
            'type' => $type instanceof \BackedEnum ? (string) $type->value : (string) $type,
            'method' => $method instanceof \BackedEnum ? (string) $method->value : (string) $method,
            'amount' => (string) $this->resource->amount,
            'paid_on' => $this->resource->paid_on?->toDateString(),
        ];
    }
}
