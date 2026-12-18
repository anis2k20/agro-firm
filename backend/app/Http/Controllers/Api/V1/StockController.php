<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PortalVisibility;
use App\Http\Controllers\Controller;
use App\Http\Resources\Portal\PortalStockResource;
use App\Models\Product;
use App\Services\Accounting\ProductStockService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function __construct(private readonly ProductStockService $stock) {}

    public function index(Request $request): JsonResponse
    {
        $products = Product::query()
            ->where('is_active', true)
            ->where('portal_visibility', '!=', PortalVisibility::Hidden->value)
            ->orderBy('name_en')
            ->orderBy('id')
            ->get();

        $quantities = $this->stock->availableQuantities($products);

        $data = $products
            ->map(fn (Product $product): array => (new PortalStockResource(
                $product,
                $quantities[(int) $product->getKey()] ?? '0.000',
            ))->toArray($request))
            ->values()
            ->all();

        return ApiResponse::success($data);
    }
}
