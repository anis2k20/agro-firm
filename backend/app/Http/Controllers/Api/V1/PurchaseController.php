<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Portal\PortalPurchaseDetailResource;
use App\Http\Resources\Portal\PortalPurchaseResource;
use App\Models\Sale;
use App\Services\Sales\ReceiptPdfService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PurchaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $customer = $request->user()->customer;

        $sales = Sale::query()
            ->where('customer_id', $customer->getKey())
            ->orderByDesc('sold_on')
            ->orderByDesc('id')
            ->paginate(15);

        $data = PortalPurchaseResource::collection($sales->getCollection())->resolve($request);

        return ApiResponse::paginated($sales, $data);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $sale = $this->scopedSale($request, $id);

        $sale->load([
            'items' => fn ($query) => $query->orderBy('id'),
            'items.product',
            'payments' => fn ($query) => $query
                ->whereNull('reversed_at')
                ->orderBy('paid_on')
                ->orderBy('id'),
        ]);

        return ApiResponse::success(
            (new PortalPurchaseDetailResource($sale))->resolve($request),
        );
    }

    public function receipt(Request $request, int $id, ReceiptPdfService $pdf): Response
    {
        $sale = $this->scopedSale($request, $id);

        $sale->load([
            'customer',
            'items' => fn ($query) => $query->orderBy('id'),
            'items.product',
            'payments' => fn ($query) => $query
                ->whereNull('reversed_at')
                ->orderBy('paid_on')
                ->orderBy('id'),
        ]);

        $format = $request->query('format') === 'thermal' ? 'thermal' : 'a4';
        $contents = $pdf->render($sale, $format);
        $invoice = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $sale->invoice_no) ?: 'sale';

        return response()->make($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="receipt-'.$invoice.'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function scopedSale(Request $request, int $id): Sale
    {
        $customer = $request->user()->customer;

        return Sale::query()
            ->where('customer_id', $customer->getKey())
            ->whereKey($id)
            ->firstOrFail();
    }
}
