<?php

namespace App\Http\Resources\Portal;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Payment $resource
 */
class PortalSalePaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $method = $this->resource->method;

        return [
            'method' => $method instanceof \BackedEnum ? (string) $method->value : (string) $method,
            'amount' => (string) $this->resource->amount,
            'paid_on' => $this->resource->paid_on?->toDateString(),
        ];
    }
}
