<?php

namespace App\Http\Resources\Portal;

use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Voucher $resource
 */
class PortalVoucherResource extends JsonResource
{
    public function __construct(Voucher $voucher, private readonly string $balance)
    {
        parent::__construct($voucher);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->resource->status;

        return [
            'code' => $this->resource->code,
            'amount' => (string) $this->resource->amount,
            'balance' => $this->balance,
            'expires_on' => $this->resource->expires_on?->toDateString(),
            'status' => $status instanceof \BackedEnum ? (string) $status->value : (string) $status,
        ];
    }
}
