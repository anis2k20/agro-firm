<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Portal\PortalPaymentResource;
use App\Models\Payment;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $customer = $request->user()->customer;

        $payments = Payment::query()
            ->with('sale:id,invoice_no')
            ->where('customer_id', $customer->getKey())
            ->whereNull('reversed_at')
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate(15);

        $data = PortalPaymentResource::collection($payments->getCollection())->resolve($request);

        return ApiResponse::paginated($payments, $data);
    }
}
