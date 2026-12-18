<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Portal\PortalMeResource;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\VoucherService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function __construct(
        private readonly CustomerLedgerService $ledger,
        private readonly VoucherService $vouchers,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $account = $request->user();
        $customer = $account->customer;

        return ApiResponse::success(
            (new PortalMeResource(
                $account,
                $this->ledger->currentDue($customer),
                $this->vouchers->customerBalance($customer),
            ))->resolve($request),
        );
    }
}
