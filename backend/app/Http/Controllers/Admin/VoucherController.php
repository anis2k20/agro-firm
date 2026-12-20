<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Vouchers\CancelVoucher;
use App\Actions\Vouchers\IssueVoucher;
use App\Enums\VoucherStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelVoucherRequest;
use App\Http\Requests\Admin\StoreVoucherRequest;
use App\Models\Customer;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Services\Accounting\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class VoucherController extends Controller
{
    public function __construct(private readonly VoucherService $vouchers) {}

    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Voucher::class);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        if (! in_array($status, array_column(VoucherStatus::cases(), 'value'), true)) {
            $status = '';
        }

        $vouchers = Voucher::query()
            ->with('customer')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('code', 'like', '%'.$search.'%')
                        ->orWhereHas('customer', function ($customerQuery) use ($search): void {
                            $customerQuery->where('name', 'like', '%'.$search.'%')
                                ->orWhere('phone', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $balances = [];

        foreach ($vouchers as $voucher) {
            $balances[$voucher->getKey()] = $this->vouchers->balance($voucher);
        }

        return Inertia::render('Vouchers/Index', [
            'title' => __('admin.vouchers.title'),
            'hint' => __('admin.vouchers.hint'),
            'filters' => ['q' => $search, 'status' => $status],
            'options' => ['statuses' => VoucherStatus::options()],
            'records' => $vouchers->through(fn (Voucher $voucher): array => [
                'id' => $voucher->getKey(),
                'code' => $voucher->code,
                'customer_name' => $voucher->customer?->name,
                'amount' => $voucher->amount,
                'balance' => $balances[$voucher->getKey()] ?? '0.00',
                'issued_on' => $voucher->issued_on?->format('d/m/Y'),
                'expires_on' => $voucher->expires_on?->format('d/m/Y'),
                'status' => $voucher->status->value,
                'status_label' => $voucher->status->label(),
                'is_active' => $voucher->isActive(),
                'show_url' => route('vouchers.show', $voucher),
            ]),
            'can' => ['issue' => $request->user()->can('create', Voucher::class)],
            'urls' => [
                'index' => route('vouchers.index'),
                'create' => route('vouchers.create'),
            ],
            'labels' => [
                'new' => __('admin.vouchers.new'),
                'search' => __('admin.common.search'),
                'reset' => __('admin.common.reset'),
                'search_hint' => __('admin.vouchers.search_hint'),
                'empty' => __('admin.vouchers.empty'),
                'none' => __('admin.common.none'),
                'code' => __('admin.vouchers.fields.code'),
                'customer' => __('admin.vouchers.fields.customer'),
                'amount' => __('admin.vouchers.fields.amount'),
                'balance' => __('admin.vouchers.fields.balance'),
                'issued_on' => __('admin.vouchers.fields.issued_on'),
                'expires_on' => __('admin.vouchers.fields.expires_on'),
                'status' => __('admin.vouchers.fields.status'),
                'actions' => __('admin.common.actions'),
                'view' => __('admin.common.view'),
                'previous' => __('admin.common.previous'),
                'next' => __('admin.common.next'),
            ],
        ]);
    }

    public function create(Request $request): InertiaResponse
    {
        $this->authorize('create', Voucher::class);

        $today = now()->toDateString();
        $selectedCustomerId = filter_var($request->query('customer_id'), FILTER_VALIDATE_INT);
        $selectedCustomerId = $selectedCustomerId === false ? null : $selectedCustomerId;

        $customerOptions = Customer::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'phone'])
            ->mapWithKeys(fn (Customer $customer): array => [
                $customer->getKey() => $customer->phone
                    ? $customer->name.' ('.$customer->phone.')'
                    : $customer->name,
            ])
            ->all();

        return Inertia::render('Vouchers/Create', [
            'title' => __('admin.vouchers.create_title'),
            'hint' => __('admin.vouchers.create_hint'),
            'today' => $today,
            'defaults' => [
                'customer_id' => $selectedCustomerId,
                'issued_on' => $today,
                'expires_on' => $this->vouchers->defaultExpiry($today),
            ],
            'options' => ['customers' => $customerOptions],
            'urls' => [
                'store' => route('vouchers.store'),
                'index' => route('vouchers.index'),
            ],
            'labels' => [
                'back' => __('admin.common.back'),
                'cancel' => __('admin.common.cancel'),
                'none' => __('admin.common.none'),
                'submit' => __('admin.vouchers.new'),
                'customer' => __('admin.vouchers.fields.customer'),
                'amount' => __('admin.vouchers.fields.amount'),
                'issued_on' => __('admin.vouchers.fields.issued_on'),
                'expires_on' => __('admin.vouchers.fields.expires_on'),
                'expires_on_hint' => __('admin.vouchers.fields.expires_on_hint'),
                'notes' => __('admin.vouchers.fields.notes'),
            ],
        ]);
    }

    public function store(StoreVoucherRequest $request, IssueVoucher $action): RedirectResponse
    {
        $this->authorize('create', Voucher::class);

        $voucher = $action->handle($request->validated());

        return redirect()
            ->route('vouchers.show', $voucher)
            ->with('status', __('admin.messages.voucher_issued'));
    }

    public function show(Request $request, Voucher $voucher): InertiaResponse
    {
        $this->authorize('view', $voucher);

        $voucher->load([
            'customer',
            'creator',
            'saleReturn.sale',
            'redemptions.sale',
            'redemptions.payment',
        ]);

        $hasRedemptions = $voucher->redemptions->isNotEmpty();
        $canViewCustomers = $request->user()->can('customers.view');
        $canViewSales = $request->user()->can('sales.view');
        $canCancel = $request->user()->can('cancel', $voucher)
            && $voucher->isActive()
            && ! $hasRedemptions;

        $detail = [
            'id' => $voucher->getKey(),
            'code' => $voucher->code,
            'customer_name' => $voucher->customer?->name,
            'amount' => $voucher->amount,
            'balance' => $this->vouchers->balance($voucher),
            'issued_on' => $voucher->issued_on?->format('d/m/Y'),
            'expires_on' => $voucher->expires_on?->format('d/m/Y'),
            'status' => $voucher->status->value,
            'status_label' => $voucher->status->label(),
            'source' => $voucher->source->value,
            'source_label' => $voucher->source->label(),
            'created_by_name' => $voucher->creator?->name,
            'notes' => $voucher->notes,
        ];

        if ($canViewCustomers && $voucher->customer !== null) {
            $detail['customer_url'] = route('customers.show', $voucher->customer_id);
        }

        if ($voucher->saleReturn !== null) {
            $saleReturn = [
                'return_no' => $voucher->saleReturn->return_no,
            ];

            if ($canViewSales && $voucher->saleReturn->sale_id !== null) {
                $saleReturn['sale_url'] = route('sales.show', $voucher->saleReturn->sale_id);
            }

            $detail['sale_return'] = $saleReturn;
        }

        $redemptions = $voucher->redemptions->map(function (VoucherRedemption $redemption) use ($canViewSales): array {
            $row = [
                'sale_invoice_no' => $redemption->sale?->invoice_no,
                'amount' => $redemption->amount,
                'redeemed_on' => $redemption->payment?->paid_on?->format('d/m/Y'),
                'reversed_at' => $redemption->reversed_at?->format('d/m/Y H:i'),
            ];

            if ($canViewSales && $redemption->sale_id !== null && $redemption->sale !== null) {
                $row['sale_url'] = route('sales.show', $redemption->sale_id);
            }

            return $row;
        })->values()->all();

        $urls = ['index' => route('vouchers.index')];
        $labels = [
            'back' => __('admin.common.back'),
            'cancel' => __('admin.common.cancel'),
            'summary' => __('admin.vouchers.sections.summary'),
            'redemptions' => __('admin.vouchers.sections.redemptions'),
            'code' => __('admin.vouchers.fields.code'),
            'customer' => __('admin.vouchers.fields.customer'),
            'amount' => __('admin.vouchers.fields.amount'),
            'balance' => __('admin.vouchers.fields.balance'),
            'issued_on' => __('admin.vouchers.fields.issued_on'),
            'expires_on' => __('admin.vouchers.fields.expires_on'),
            'status' => __('admin.vouchers.fields.status'),
            'source' => __('admin.vouchers.fields.source'),
            'created_by' => __('admin.vouchers.fields.created_by'),
            'sale_return' => __('admin.vouchers.fields.sale_return'),
            'notes' => __('admin.vouchers.fields.notes'),
            'sale' => __('admin.vouchers.fields.sale'),
            'redeemed_amount' => __('admin.vouchers.fields.redeemed_amount'),
            'redeemed_on' => __('admin.vouchers.fields.redeemed_on'),
            'reversed_at' => __('admin.vouchers.fields.reversed_at'),
            'not_redeemed' => __('admin.vouchers.fields.not_redeemed'),
        ];

        if ($canCancel) {
            $urls['cancel'] = route('vouchers.cancel', $voucher);
            $labels['cancel_action'] = __('admin.vouchers.fields.cancel_action');
            $labels['cancel_hint'] = __('admin.vouchers.fields.cancel_hint');
            $labels['cancel_confirm'] = __('admin.vouchers.fields.cancel_hint');
        }

        return Inertia::render('Vouchers/Show', [
            'title' => __('admin.vouchers.detail_title', ['code' => $voucher->code]),
            'voucher' => $detail,
            'redemptions' => $redemptions,
            'can' => ['cancel' => $canCancel],
            'urls' => $urls,
            'labels' => $labels,
        ]);
    }

    public function cancel(CancelVoucherRequest $request, Voucher $voucher, CancelVoucher $action): RedirectResponse
    {
        $this->authorize('cancel', $voucher);

        $action->handle($voucher);

        return redirect()
            ->route('vouchers.show', $voucher)
            ->with('status', __('admin.messages.voucher_cancelled'));
    }
}
