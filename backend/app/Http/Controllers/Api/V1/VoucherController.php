<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Portal\PortalVoucherResource;
use App\Models\Voucher;
use App\Services\Accounting\VoucherService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function __construct(private readonly VoucherService $vouchers) {}

    public function index(Request $request): JsonResponse
    {
        $customer = $request->user()->customer;

        $vouchers = Voucher::query()
            ->where('customer_id', $customer->getKey())
            ->orderByDesc('id')
            ->get();

        $balances = $this->vouchers->balances($vouchers);

        $data = $vouchers
            ->map(fn (Voucher $voucher): array => (new PortalVoucherResource(
                $voucher,
                $balances[(int) $voucher->getKey()],
            ))->toArray($request))
            ->values()
            ->all();

        return ApiResponse::success($data);
    }
}
