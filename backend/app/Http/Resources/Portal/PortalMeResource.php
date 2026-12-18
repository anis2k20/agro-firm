<?php

namespace App\Http\Resources\Portal;

use App\Models\CustomerAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CustomerAccount $resource
 */
class PortalMeResource extends JsonResource
{
    public function __construct(
        CustomerAccount $account,
        private readonly string $totalDue,
        private readonly string $voucherBalance,
    ) {
        parent::__construct($account);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->resource->customer?->name,
            'phone' => $this->resource->phone,
            'total_due' => $this->totalDue,
            'voucher_balance' => $this->voucherBalance,
        ];
    }
}
