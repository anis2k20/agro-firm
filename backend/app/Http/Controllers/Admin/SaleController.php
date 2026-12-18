<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Sales\CancelSale;
use App\Actions\Sales\CreateSale;
use App\Enums\DiscountType;
use App\Enums\LivestockStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelSaleRequest;
use App\Http\Requests\Admin\StoreSaleRequest;
use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\Accounting\MoneyMath;
use App\Services\Accounting\ProductUnitConverter;
use App\Services\Sales\ReceiptPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private readonly ProductUnitConverter $converter) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Sale::class);

        $search = trim((string) $request->query('q', ''));

        $sales = Sale::query()
            ->with('customer')
            ->when($search !== '', fn ($query) => $query->where('invoice_no', 'like', '%'.$search.'%'))
            ->orderByDesc('sold_on')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.sales.index', [
            'sales' => $sales,
            'search' => $search,
            'canCreate' => $request->user()->can('sales.create'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Sale::class);

        return view('admin.sales.create', [
            'customerOptions' => $this->customerOptions(),
            'productData' => $this->productData(),
            'unitOptions' => $this->unitOptions(),
            'today' => now()->toDateString(),
            'paymentMethodOptions' => $this->paymentMethodOptions(),
            'discountTypeOptions' => DiscountType::options(),
            'canOverrideWithdrawal' => $request->user()->can('withdrawal.override'),
        ]);
    }

    public function store(StoreSaleRequest $request, CreateSale $action): RedirectResponse
    {
        $this->authorize('create', Sale::class);

        $sale = $action->handle($request->validated());

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', __('admin.messages.sale_created'));
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorize('view', $sale);

        return view('admin.sales.show', [
            'sale' => $this->loadSale($sale),
            'canPrint' => $request->user()->can('sales.print'),
            'canCancel' => $request->user()->can('cancel', $sale),
            'canReturn' => $request->user()->can('createReturn', $sale),
            'today' => now()->toDateString(),
        ]);
    }

    public function cancel(
        CancelSaleRequest $request,
        Sale $sale,
        CancelSale $action,
    ): RedirectResponse {
        $this->authorize('cancel', $sale);

        $action->handle($sale, (string) $request->validated()['cancel_reason']);

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', __('admin.messages.sale_cancelled'));
    }

    public function print(Sale $sale, Request $request): View
    {
        $this->authorize('print', $sale);

        $format = $request->query('format') === 'thermal' ? 'thermal' : 'a4';
        $settings = Setting::allValues();

        return view('admin.sales.print', [
            'sale' => $this->loadSale($sale),
            'format' => $format,
            'farmName' => $settings['farm_name'] ?? config('app.name'),
            'farmAddress' => $settings['address'] ?? null,
            'farmPhone' => $settings['phone'] ?? null,
            'receiptFooter' => $settings['receipt_footer'] ?? null,
        ]);
    }

    public function receiptPdf(Request $request, Sale $sale, ReceiptPdfService $pdf): Response
    {
        $this->authorize('print', $sale);

        $format = $request->query('format') === 'thermal' ? 'thermal' : 'a4';
        $contents = $pdf->render($this->loadSale($sale), $format);
        $invoice = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $sale->invoice_no) ?: 'sale';

        return response()->make($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="receipt-'.$invoice.'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function loadSale(Sale $sale): Sale
    {
        return $sale->load([
            'customer',
            'creator',
            'items.product',
            'items.livestockUnit',
            'items.allocations.livestockUnit',
            'items.allocations.productLot',
            'items.returnItems',
            'payments.voucherRedemption.voucher',
            'returns.items.saleItem.product',
            'returns.voucher',
            'returns.creator',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function customerOptions(): array
    {
        return Customer::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'phone'])
            ->mapWithKeys(fn (Customer $customer): array => [
                $customer->getKey() => $customer->phone
                    ? $customer->name.' ('.$customer->phone.')'
                    : $customer->name,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function productData(): array
    {
        $locale = app()->getLocale();

        $lotTotals = ProductLot::query()
            ->remaining()
            ->selectRaw('product_id, SUM(quantity_remaining) as total')
            ->groupBy('product_id')
            ->pluck('total', 'product_id');

        return Product::query()
            ->where('is_active', true)
            ->orderBy('name_en')
            ->get()
            ->map(function (Product $product) use ($locale, $lotTotals): array {
                return [
                    'id' => $product->getKey(),
                    'name' => $locale === 'bn' ? $product->name_bn : $product->name_en,
                    'kind' => $product->kind->value,
                    'stock_mode' => $product->stock_mode->value,
                    'base_unit' => $this->converter->baseUnitValue($product),
                    'base_unit_label' => $product->base_unit->label(),
                    'default_price' => (string) $product->default_price,
                    'units' => $this->converter->units($product),
                    'lot_remaining' => $product->stock_mode->value === 'lot'
                        ? MoneyMath::round((string) ($lotTotals[$product->getKey()] ?? '0'), MoneyMath::QUANTITY_SCALE)
                        : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function paymentMethodOptions(): array
    {
        $options = [];

        foreach (PaymentMethod::collectedValues() as $value) {
            $options[$value] = __('admin.enums.'.$value);
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private function unitOptions(): array
    {
        return LivestockUnit::query()
            ->whereIn('status', [
                LivestockStatus::Running->value,
                LivestockStatus::PartiallySold->value,
            ])
            ->orderBy('code')
            ->pluck('code', 'id')
            ->all();
    }
}
