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
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\Setting;
use App\Services\Accounting\MoneyMath;
use App\Services\Accounting\ProductUnitConverter;
use App\Services\Sales\ReceiptPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SaleController extends Controller
{
    public function __construct(private readonly ProductUnitConverter $converter) {}

    public function index(Request $request): InertiaResponse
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

        return Inertia::render('Sales/Index', [
            'title' => __('admin.sales.title'),
            'hint' => __('admin.sales.hint'),
            'filters' => ['q' => $search],
            'records' => $sales->through(fn (Sale $sale): array => [
                'id' => $sale->getKey(),
                'invoice_no' => $sale->invoice_no,
                'sold_on' => $sale->sold_on?->format('d/m/Y'),
                'customer_name' => $sale->customer?->name,
                'total' => $sale->total,
                'paid_total' => $sale->paid_total,
                'due_amount' => $sale->due_amount,
                'status' => $sale->status?->value,
                'status_label' => $sale->status?->label(),
                'is_cancelled' => $sale->isCancelled(),
                'show_url' => route('sales.show', $sale),
            ]),
            'can' => ['create' => $request->user()->can('sales.create')],
            'urls' => [
                'index' => route('sales.index'),
                'create' => route('sales.create'),
            ],
            'labels' => [
                'new' => __('admin.sales.new'),
                'search' => __('admin.common.search'),
                'reset' => __('admin.common.reset'),
                'search_hint' => __('admin.sales.search_hint'),
                'empty' => __('admin.sales.empty'),
                'invoice_no' => __('admin.sales.fields.invoice_no'),
                'sold_on' => __('admin.sales.fields.sold_on'),
                'customer' => __('admin.sales.fields.customer'),
                'total' => __('admin.sales.fields.total'),
                'paid_total' => __('admin.sales.fields.paid_total'),
                'due_amount' => __('admin.sales.fields.due_amount'),
                'status' => __('admin.sales.fields.status'),
                'actions' => __('admin.common.actions'),
                'view' => __('admin.common.view'),
                'walk_in' => __('admin.sales.walk_in'),
                'previous' => __('admin.common.previous'),
                'next' => __('admin.common.next'),
            ],
        ]);
    }

    public function create(Request $request): InertiaResponse
    {
        $this->authorize('create', Sale::class);

        return Inertia::render('Sales/Create', [
            'title' => __('admin.sales.create_title'),
            'hint' => __('admin.sales.create_hint'),
            'today' => now()->toDateString(),
            'options' => [
                'customers' => $this->customerOptions(),
                'units' => $this->unitOptions(),
                'payment_methods' => $this->paymentMethodOptions(),
                'discount_types' => DiscountType::options(),
            ],
            'products' => $this->productData(),
            'can' => [
                'override_withdrawal' => $request->user()->can('withdrawal.override'),
            ],
            'urls' => [
                'store' => route('sales.store'),
                'index' => route('sales.index'),
            ],
            'labels' => [
                'header' => __('admin.sales.sections.header'),
                'items' => __('admin.sales.sections.items'),
                'discount' => __('admin.sales.sections.discount'),
                'payments' => __('admin.sales.sections.payments'),
                'withdrawal' => __('admin.sales.sections.withdrawal'),
                'customer' => __('admin.sales.fields.customer'),
                'sold_on' => __('admin.sales.fields.sold_on'),
                'notes' => __('admin.sales.fields.notes'),
                'line_total' => __('admin.sales.fields.line_total'),
                'total' => __('admin.sales.fields.total'),
                'due_amount' => __('admin.sales.fields.due_amount'),
                'items_hint' => __('admin.sales.items_hint'),
                'payments_hint' => __('admin.sales.payments_hint'),
                'product' => __('admin.sales.fields.product'),
                'entered_unit' => __('admin.sales.fields.entered_unit'),
                'entered_qty' => __('admin.sales.fields.entered_qty'),
                'unit_price' => __('admin.sales.fields.unit_price'),
                'line_discount' => __('admin.sales.fields.line_discount'),
                'line_discount_type' => __('admin.sales.fields.line_discount_value'),
                'line_discount_value' => __('admin.sales.fields.line_discount_value'),
                'livestock_unit' => __('admin.sales.fields.livestock_unit'),
                'weight_kg' => __('admin.sales.fields.weight_kg'),
                'discount_type' => __('admin.sales.fields.discount_type'),
                'discount_value' => __('admin.sales.fields.discount_value'),
                'payment_method' => __('admin.sales.fields.payment_method'),
                'payment_amount' => __('admin.sales.fields.payment_amount'),
                'paid_on' => __('admin.sales.fields.paid_on'),
                'reference' => __('admin.sales.fields.reference'),
                'voucher_code' => __('admin.sales.fields.voucher_code'),
                'voucher_code_hint' => __('admin.sales.voucher_code_hint'),
                'confirm_withdrawal' => __('admin.sales.fields.confirm_withdrawal'),
                'confirm_withdrawal_hint' => __('admin.sales.fields.confirm_withdrawal_hint'),
                'add_item' => __('admin.sales.fields.add_item'),
                'add_payment' => __('admin.sales.fields.add_payment'),
                'record' => __('admin.sales.record'),
                'walk_in' => __('admin.sales.walk_in'),
                'select_unit' => __('admin.sales.select_unit'),
                'none' => __('admin.common.none'),
                'delete' => __('admin.common.delete'),
                'cancel' => __('admin.common.cancel'),
                'back' => __('admin.common.back'),
            ],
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

    public function show(Request $request, Sale $sale): InertiaResponse
    {
        $this->authorize('view', $sale);

        $sale = $this->loadSale($sale);
        $locale = app()->getLocale();
        $user = $request->user();
        $canViewVouchers = $user->can('vouchers.view');
        $canPrint = $user->can('print', $sale);
        $canCancel = $user->can('cancel', $sale);
        $canReturn = $user->can('createReturn', $sale);

        $items = $sale->items->map(function (SaleItem $line) use ($locale): array {
            $productName = $line->product
                ? ($locale === 'bn' ? $line->product->name_bn : $line->product->name_en)
                : '—';

            return [
                'id' => $line->getKey(),
                'product_name' => $productName,
                'base_unit_label' => $line->product?->base_unit?->label(),
                'entered_unit' => $line->entered_unit,
                'entered_qty' => $line->entered_qty,
                'base_qty' => $line->base_qty,
                'unit_price' => $line->unit_price,
                'line_discount_type' => $line->line_discount_type->value,
                'line_discount_type_label' => $line->line_discount_type->label(),
                'line_discount_value' => $line->line_discount_value,
                'line_total' => $line->line_total,
                'net_total' => $line->net_total,
                'allocations' => $line->allocations->map(fn ($allocation): array => [
                    'quantity' => $allocation->quantity,
                    'unit_code' => $allocation->livestockUnit?->code,
                    'revenue' => $allocation->revenue,
                ])->values()->all(),
            ];
        })->values()->all();

        $payments = $sale->payments->map(function ($payment) use ($canViewVouchers): array {
            $voucher = $payment->voucherRedemption?->voucher;
            $row = [
                'id' => $payment->getKey(),
                'method' => $payment->method->value,
                'method_label' => $payment->method->label(),
                'amount' => $payment->amount,
                'paid_on' => $payment->paid_on?->format('d/m/Y'),
                'reference' => $payment->reference,
                'voucher_code' => $voucher?->code,
                'is_reversed' => $payment->isReversed(),
            ];

            if ($canViewVouchers && $voucher !== null) {
                $row['voucher_show_url'] = route('vouchers.show', $voucher);
            }

            return $row;
        })->values()->all();

        $returns = $sale->returns->map(function (SaleReturn $saleReturn) use ($canViewVouchers): array {
            $row = [
                'return_no' => $saleReturn->return_no,
                'returned_on' => $saleReturn->returned_on?->format('d/m/Y'),
                'refund_method_label' => $saleReturn->refund_method->label(),
                'total' => $saleReturn->total,
                'reason' => $saleReturn->reason,
                'voucher_code' => $saleReturn->voucher?->code,
            ];

            if ($canViewVouchers && $saleReturn->voucher !== null) {
                $row['voucher_show_url'] = route('vouchers.show', $saleReturn->voucher);
            }

            return $row;
        })->values()->all();

        $urls = ['index' => route('sales.index')];

        if ($canReturn && ! $sale->isCancelled()) {
            $urls['return_create'] = route('sales.returns.create', $sale);
        }

        if ($canPrint) {
            $urls['print_a4'] = route('sales.print', ['sale' => $sale, 'format' => 'a4']);
            $urls['print_thermal'] = route('sales.print', ['sale' => $sale, 'format' => 'thermal']);
            $urls['pdf_a4'] = route('sales.receipt.pdf', ['sale' => $sale, 'format' => 'a4']);
            $urls['pdf_thermal'] = route('sales.receipt.pdf', ['sale' => $sale, 'format' => 'thermal']);
        }

        if ($canCancel && ! $sale->isCancelled()) {
            $urls['cancel'] = route('sales.cancel', $sale);
        }

        $labels = [
            'back' => __('admin.common.back'),
            'walk_in' => __('admin.sales.walk_in'),
            'withdrawal_overridden' => __('admin.sales.withdrawal_overridden'),
            'header' => __('admin.sales.sections.header'),
            'items' => __('admin.sales.sections.items'),
            'totals' => __('admin.sales.sections.totals'),
            'payments' => __('admin.sales.sections.payments'),
            'returns' => __('admin.sales.sections.returns'),
            'cancel' => __('admin.sales.sections.cancel'),
            'no_payments' => __('admin.sales.no_payments'),
            'no_returns' => __('admin.common.no_records'),
            'invoice_no' => __('admin.sales.fields.invoice_no'),
            'customer' => __('admin.sales.fields.customer'),
            'phone' => __('admin.sales.fields.phone'),
            'sold_on' => __('admin.sales.fields.sold_on'),
            'created_by' => __('admin.sales.fields.created_by'),
            'cancelled_at' => __('admin.sales.fields.cancelled_at'),
            'cancel_reason' => __('admin.sales.fields.cancel_reason'),
            'notes' => __('admin.sales.fields.notes'),
            'line' => __('admin.sales.fields.line'),
            'product' => __('admin.sales.fields.product'),
            'quantity' => __('admin.sales.fields.quantity'),
            'unit_price' => __('admin.sales.fields.unit_price'),
            'line_discount' => __('admin.sales.fields.line_discount'),
            'line_total' => __('admin.sales.fields.line_total'),
            'net_total' => __('admin.sales.fields.net_total'),
            'allocations' => __('admin.sales.fields.allocations'),
            'subtotal' => __('admin.sales.fields.subtotal'),
            'discount_type' => __('admin.sales.fields.discount_type'),
            'discount_value' => __('admin.sales.fields.discount_value'),
            'discount_total' => __('admin.sales.fields.discount_total'),
            'total' => __('admin.sales.fields.total'),
            'paid_total' => __('admin.sales.fields.paid_total'),
            'due_amount' => __('admin.sales.fields.due_amount'),
            'status' => __('admin.sales.fields.status'),
            'payment_method' => __('admin.sales.fields.payment_method'),
            'payment_amount' => __('admin.sales.fields.payment_amount'),
            'paid_on' => __('admin.sales.fields.paid_on'),
            'reference' => __('admin.sales.fields.reference'),
            'reversed' => __('admin.sales.fields.reversed'),
            'return_no' => __('admin.sales.fields.return_no'),
            'returned_on' => __('admin.sales.fields.returned_on'),
            'refund_method' => __('admin.sales.fields.refund_method'),
            'return_total' => __('admin.sales.fields.return_total'),
            'reason' => __('admin.sales.fields.reason'),
            'voucher' => __('admin.sales.fields.voucher'),
        ];

        if ($canReturn && ! $sale->isCancelled()) {
            $labels['return_action'] = __('admin.sales.return_action');
        }

        if ($canPrint) {
            $labels['print_a4'] = __('admin.sales.print_a4');
            $labels['print_thermal'] = __('admin.sales.print_thermal');
            $labels['download_pdf_a4'] = __('admin.sales.download_pdf_a4');
            $labels['download_pdf_thermal'] = __('admin.sales.download_pdf_thermal');
        }

        if ($canCancel && ! $sale->isCancelled()) {
            $labels['cancel_action'] = __('admin.sales.cancel_action');
            $labels['cancel_confirm'] = __('admin.sales.cancel_confirm');
        }

        return Inertia::render('Sales/Show', [
            'title' => __('admin.sales.detail_title', ['no' => $sale->invoice_no]),
            'sale' => [
                'id' => $sale->getKey(),
                'invoice_no' => $sale->invoice_no,
                'sold_on' => $sale->sold_on?->format('d/m/Y'),
                'customer_name' => $sale->customer?->name,
                'customer_phone' => $sale->customer?->phone,
                'created_by_name' => $sale->creator?->name,
                'status' => $sale->status->value,
                'status_label' => $sale->status->label(),
                'is_cancelled' => $sale->isCancelled(),
                'cancelled_at' => $sale->cancelled_at?->format('d/m/Y H:i'),
                'cancel_reason' => $sale->cancel_reason,
                'notes' => $sale->notes,
                'withdrawal_overridden' => (bool) $sale->withdrawal_overridden,
                'items' => $items,
                'payments' => $payments,
                'returns' => $returns,
                'totals' => [
                    'subtotal' => $sale->subtotal,
                    'discount_type' => $sale->discount_type->value,
                    'discount_type_label' => $sale->discount_type->label(),
                    'discount_value' => $sale->discount_value,
                    'discount_total' => $sale->discount_total,
                    'total' => $sale->total,
                    'paid_total' => $sale->paid_total,
                    'due_amount' => $sale->due_amount,
                ],
            ],
            'can' => [
                'print' => $canPrint,
                'cancel' => $canCancel,
                'return' => $canReturn,
            ],
            'urls' => $urls,
            'labels' => $labels,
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

        return view('print.sales.receipt', [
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
