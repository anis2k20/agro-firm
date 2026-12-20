<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Customers\AdjustCustomerLedger;
use App\Actions\Customers\CollectDue;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustLedgerRequest;
use App\Http\Requests\Admin\CollectDueRequest;
use App\Http\Requests\Admin\StoreCustomerRequest;
use App\Http\Requests\Admin\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\CustomerLedger;
use App\Models\Sale;
use App\Models\Voucher;
use App\Services\Accounting\CustomerLedgerService;
use App\Services\Accounting\VoucherService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerLedgerService $ledger,
        private readonly VoucherService $vouchers,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Customer::class);

        $user = $request->user();
        $canManage = $user->can('customers.manage');
        $canSeeCreditLimit = $user->can('customers.credit_limit');
        $canDelete = $canManage;
        $search = trim((string) $request->query('q', ''));

        $customers = Customer::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $labels = [
            'new' => __('admin.customers.new'),
            'search' => __('admin.common.search'),
            'reset' => __('admin.common.reset'),
            'search_hint' => __('admin.customers.search_hint'),
            'empty' => __('admin.customers.empty'),
            'actions' => __('admin.common.actions'),
            'edit' => __('admin.common.edit'),
            'delete' => __('admin.common.delete'),
            'cancel' => __('admin.common.cancel'),
            'confirm_delete' => __('admin.master.confirm_delete'),
            'active' => __('admin.common.active'),
            'inactive' => __('admin.common.inactive'),
            'status' => __('admin.customers.fields.status'),
            'name' => __('admin.customers.fields.name'),
            'phone' => __('admin.customers.fields.phone'),
            'address' => __('admin.customers.fields.address'),
            'previous' => __('admin.common.previous'),
            'next' => __('admin.common.next'),
        ];

        if ($canSeeCreditLimit) {
            $labels['credit_limit'] = __('admin.customers.fields.credit_limit');
        }

        return Inertia::render('Customers/Index', [
            'title' => __('admin.customers.title'),
            'hint' => __('admin.customers.hint'),
            'filters' => ['q' => $search],
            'records' => $customers->through(function (Customer $customer) use ($canManage, $canDelete, $canSeeCreditLimit): array {
                $row = [
                    'id' => $customer->getKey(),
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'address' => $customer->address,
                    'is_active' => (bool) $customer->is_active,
                    'show_url' => route('customers.show', $customer),
                ];

                if ($canSeeCreditLimit) {
                    $row['credit_limit'] = $customer->credit_limit;
                }

                if ($canManage) {
                    $row['edit_url'] = route('customers.edit', $customer);
                }

                if ($canDelete) {
                    $row['destroy_url'] = route('customers.destroy', $customer);
                }

                return $row;
            }),
            'can' => [
                'manage' => $canManage,
                'delete' => $canDelete,
            ],
            'urls' => [
                'index' => route('customers.index'),
                'create' => route('customers.create'),
            ],
            'labels' => $labels,
        ]);
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', Customer::class);

        return $this->formView(new Customer);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $this->authorize('create', Customer::class);

        $data = $this->filteredData($request);

        DB::transaction(function () use ($data): void {
            $customer = Customer::create($data);

            AuditLogger::log('customers.created', $customer, [], $this->auditPayload($customer));
        });

        return redirect()
            ->route('customers.index')
            ->with('status', __('admin.messages.record_created'));
    }

    public function show(Customer $customer, Request $request): InertiaResponse
    {
        $this->authorize('view', $customer);

        $sales = Sale::query()
            ->where('customer_id', $customer->getKey())
            ->orderByDesc('sold_on')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $ledgerEntries = CustomerLedger::query()
            ->where('customer_id', $customer->getKey())
            ->with('creator:id,name')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $vouchers = Voucher::query()
            ->where('customer_id', $customer->getKey())
            ->orderByDesc('id')
            ->get();

        $voucherBalances = [];

        foreach ($vouchers as $voucher) {
            $voucherBalances[$voucher->getKey()] = $this->vouchers->balance($voucher);
        }

        $saleOutstanding = [];

        foreach ($sales as $sale) {
            if ($sale->status === SaleStatus::Completed) {
                $saleOutstanding[$sale->getKey()] = $this->ledger->saleOutstanding($sale);
            }
        }

        $currentDue = $this->ledger->currentDue($customer);
        $voucherBalance = $this->vouchers->customerBalance($customer);
        $user = $request->user();
        $portalAccount = $customer->portalAccount()->first();

        $canManage = $user->can('customers.manage');
        $canSeeCreditLimit = $user->can('customers.credit_limit');
        $canManagePortalAccount = $user->can('managePortalAccount', $customer);
        $canCollectDue = $user->can('collectDue', $customer) && bccomp($currentDue, '0', 2) > 0;
        $canIssueVoucher = $user->can('create', Voucher::class);
        $canAdjustLedger = $user->can('adjustLedger', $customer);
        $canViewVouchers = $user->can('vouchers.view');
        $canViewSales = $user->can('sales.view');

        $customerData = [
            'id' => $customer->getKey(),
            'name' => $customer->name,
            'phone' => $customer->phone,
            'address' => $customer->address,
            'notes' => $customer->notes,
            'is_active' => (bool) $customer->is_active,
        ];

        if ($canSeeCreditLimit) {
            $customerData['credit_limit'] = $customer->credit_limit;
        }

        $salesRows = $sales->map(function (Sale $sale) use ($saleOutstanding, $canViewSales): array {
            $isCancelled = $sale->isCancelled();

            $row = [
                'id' => $sale->getKey(),
                'invoice_no' => $sale->invoice_no,
                'sold_on' => $sale->sold_on?->format('d/m/Y'),
                'total' => $sale->total,
                'outstanding' => $isCancelled ? null : ($saleOutstanding[$sale->getKey()] ?? $sale->due_amount),
                'status' => $sale->status?->value,
                'status_label' => $sale->status?->label(),
                'is_cancelled' => $isCancelled,
            ];

            if ($canViewSales) {
                $row['show_url'] = route('sales.show', $sale);
            }

            return $row;
        })->values()->all();

        $ledgerRows = $ledgerEntries->map(function (CustomerLedger $entry): array {
            return [
                'id' => $entry->getKey(),
                'entry_date' => $entry->entry_date?->format('d/m/Y'),
                'entry_type' => $entry->entry_type?->value,
                'entry_type_label' => $entry->entry_type?->label(),
                'debit' => $entry->debit,
                'credit' => $entry->credit,
                'balance_after' => $entry->balance_after,
                'note' => $entry->note,
                'created_by_name' => $entry->creator?->name,
            ];
        })->values()->all();

        $voucherRows = $vouchers->map(function (Voucher $voucher) use ($voucherBalances, $canViewVouchers): array {
            $row = [
                'id' => $voucher->getKey(),
                'code' => $voucher->code,
                'amount' => $voucher->amount,
                'balance' => $voucherBalances[$voucher->getKey()] ?? '0.00',
                'issued_on' => $voucher->issued_on?->format('d/m/Y'),
                'expires_on' => $voucher->expires_on?->format('d/m/Y'),
                'status' => $voucher->status?->value,
                'status_label' => $voucher->status?->label(),
                'is_active' => $voucher->isActive(),
                'source' => $voucher->source?->value,
                'source_label' => $voucher->source?->label(),
            ];

            if ($canViewVouchers) {
                $row['show_url'] = route('vouchers.show', $voucher);
            }

            return $row;
        })->values()->all();

        $labels = [
            'back' => __('admin.common.back'),
            'edit' => __('admin.common.edit'),
            'details_title' => __('admin.customers.title'),
            'name' => __('admin.customers.fields.name'),
            'phone' => __('admin.customers.fields.phone'),
            'address' => __('admin.customers.fields.address'),
            'notes' => __('admin.customers.fields.notes'),
            'current_due' => __('admin.customers.fields.current_due'),
            'voucher_balance' => __('admin.customers.fields.voucher_balance'),
            'status' => __('admin.customers.fields.status'),
            'active' => __('admin.common.active'),
            'inactive' => __('admin.common.inactive'),
            'invoices' => __('admin.customers.fields.invoices'),
            'empty_sales' => __('admin.customers.empty_sales'),
            'invoice_no' => __('admin.sales.fields.invoice_no'),
            'sold_on' => __('admin.sales.fields.sold_on'),
            'total' => __('admin.sales.fields.total'),
            'outstanding' => __('admin.customers.fields.outstanding'),
            'ledger' => __('admin.customers.ledger'),
            'empty_ledger' => __('admin.customers.empty_ledger'),
            'entry_date' => __('admin.customers.fields.entry_date'),
            'entry_type' => __('admin.customers.fields.entry_type'),
            'debit' => __('admin.customers.fields.debit'),
            'credit' => __('admin.customers.fields.credit'),
            'balance_after' => __('admin.customers.fields.balance_after'),
            'note' => __('admin.customers.fields.note'),
            'created_by' => __('admin.customers.fields.created_by'),
            'vouchers' => __('admin.customers.fields.vouchers'),
            'empty_vouchers' => __('admin.customers.empty_vouchers'),
            'voucher_code' => __('admin.customers.fields.voucher_code'),
            'voucher_amount' => __('admin.customers.fields.voucher_amount'),
            'voucher_balance_col' => __('admin.customers.fields.voucher_balance_col'),
            'issued_on' => __('admin.customers.fields.issued_on'),
            'expires_on' => __('admin.customers.fields.expires_on'),
            'source' => __('admin.customers.fields.source'),
        ];

        if ($canSeeCreditLimit) {
            $labels['credit_limit'] = __('admin.customers.fields.credit_limit');
        }

        if ($canIssueVoucher) {
            $labels['new_voucher'] = __('admin.vouchers.new');
        }

        if ($canManagePortalAccount) {
            $labels += [
                'portal_title' => __('admin.customers.portal.title'),
                'portal_no_account' => __('admin.customers.portal.no_account'),
                'portal_create' => __('admin.customers.portal.create'),
                'portal_reset' => __('admin.customers.portal.reset'),
                'portal_reset_hint' => __('admin.customers.portal.reset_hint'),
                'portal_phone' => __('admin.customers.portal.fields.phone'),
                'portal_password' => __('admin.customers.portal.fields.password'),
                'portal_password_confirmation' => __('admin.customers.portal.fields.password_confirmation'),
                'portal_is_active' => __('admin.customers.portal.fields.is_active'),
                'portal_last_login_at' => __('admin.customers.portal.fields.last_login_at'),
            ];
        }

        if ($canCollectDue) {
            $labels += [
                'due_collection' => __('admin.customers.due_collection'),
                'amount' => __('admin.customers.fields.amount'),
                'payment_method' => __('admin.customers.fields.payment_method'),
                'paid_on' => __('admin.customers.fields.paid_on'),
                'reference' => __('admin.customers.fields.reference'),
            ];
        }

        if ($canAdjustLedger) {
            $labels += [
                'ledger_adjustment' => __('admin.customers.ledger_adjustment'),
                'direction' => __('admin.customers.fields.direction'),
                'direction_debit' => __('admin.customers.directions.debit'),
                'direction_credit' => __('admin.customers.directions.credit'),
            ];

            if (! isset($labels['amount'])) {
                $labels['amount'] = __('admin.customers.fields.amount');
            }
        }

        $urls = [
            'index' => route('customers.index'),
        ];

        if ($canManage) {
            $urls['edit'] = route('customers.edit', $customer);
        }

        if ($canIssueVoucher) {
            $urls['issue_voucher'] = route('vouchers.create', ['customer_id' => $customer->getKey()]);
        }

        if ($canManagePortalAccount) {
            $urls['portal_store'] = route('customers.portal-account.store', $customer);
            $urls['portal_reset'] = route('customers.portal-account.reset', $customer);
        }

        if ($canCollectDue) {
            $urls['collect_due'] = route('customers.collect-due', $customer);
        }

        if ($canAdjustLedger) {
            $urls['adjust_ledger'] = route('customers.ledger-adjustments.store', $customer);
        }

        $props = [
            'title' => __('admin.customers.show_title', ['name' => $customer->name]),
            'customer' => $customerData,
            'summary' => [
                'current_due' => $currentDue,
                'voucher_balance' => $voucherBalance,
            ],
            'sales' => $salesRows,
            'ledger_entries' => $ledgerRows,
            'vouchers' => $voucherRows,
            'today' => now()->toDateString(),
            'can' => [
                'manage' => $canManage,
                'manage_portal_account' => $canManagePortalAccount,
                'collect_due' => $canCollectDue,
                'issue_voucher' => $canIssueVoucher,
                'adjust_ledger' => $canAdjustLedger,
                'view_vouchers' => $canViewVouchers,
            ],
            'urls' => $urls,
            'labels' => $labels,
        ];

        if ($canManagePortalAccount) {
            $props['portal'] = [
                'account' => $portalAccount !== null ? [
                    'phone' => $portalAccount->phone,
                    'is_active' => (bool) $portalAccount->is_active,
                    'last_login_at' => $portalAccount->last_login_at?->format('d/m/Y H:i'),
                ] : null,
            ];
        }

        if ($canCollectDue) {
            $props['options'] = [
                'payment_methods' => $this->dueCollectionMethods(),
            ];
        }

        return Inertia::render('Customers/Show', $props);
    }

    public function collectDue(
        CollectDueRequest $request,
        Customer $customer,
        CollectDue $action,
    ): RedirectResponse {
        $this->authorize('collectDue', $customer);

        $data = $request->validated();
        $data['customer_id'] = $customer->getKey();

        $action->handle($data);

        return redirect()
            ->route('customers.show', $customer)
            ->with('status', __('admin.messages.due_collected'));
    }

    public function adjustLedger(
        AdjustLedgerRequest $request,
        Customer $customer,
        AdjustCustomerLedger $action,
    ): RedirectResponse {
        $this->authorize('adjustLedger', $customer);

        $data = $request->validated();
        $data['customer_id'] = $customer->getKey();

        $action->handle($data);

        return redirect()
            ->route('customers.show', $customer)
            ->with('status', __('admin.messages.ledger_adjusted'));
    }

    public function edit(Customer $customer): InertiaResponse
    {
        $this->authorize('update', $customer);

        return $this->formView($customer);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->authorize('update', $customer);

        $data = $this->filteredData($request);

        DB::transaction(function () use ($customer, $data): void {
            $oldValues = $this->auditPayload($customer);

            $customer->update($data);
            $customer->refresh();

            AuditLogger::log('customers.updated', $customer, $oldValues, $this->auditPayload($customer));
        });

        return redirect()
            ->route('customers.index')
            ->with('status', __('admin.messages.record_updated'));
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('delete', $customer);

        if ($customer->sales()->exists() || $customer->vouchers()->exists() || $customer->ledgerEntries()->exists()) {
            return back()->with('error', __('admin.messages.record_delete_blocked'));
        }

        DB::transaction(function () use ($customer): void {
            $oldValues = $this->auditPayload($customer);

            $customer->delete();

            AuditLogger::log('customers.deleted', $customer, $oldValues, []);
        });

        return redirect()
            ->route('customers.index')
            ->with('status', __('admin.messages.record_deleted'));
    }

    private function formView(Customer $customer): InertiaResponse
    {
        $canSetCreditLimit = request()->user()->can('customers.credit_limit');

        $record = [
            'id' => $customer->exists ? $customer->getKey() : null,
            'name' => $customer->name ?? '',
            'phone' => $customer->phone ?? '',
            'address' => $customer->address ?? '',
            'notes' => $customer->notes ?? '',
            'is_active' => $customer->exists ? (bool) $customer->is_active : true,
        ];

        if ($canSetCreditLimit) {
            $record['credit_limit'] = $customer->credit_limit ?? '0.00';
        }

        $labels = [
            'form_hint' => __('admin.customers.form_hint'),
            'name' => __('admin.customers.fields.name'),
            'phone' => __('admin.customers.fields.phone'),
            'address' => __('admin.customers.fields.address'),
            'notes' => __('admin.customers.fields.notes'),
            'is_active' => __('admin.customers.fields.is_active'),
            'save' => __('admin.common.save'),
            'cancel' => __('admin.common.cancel'),
            'back' => __('admin.common.back'),
        ];

        if ($canSetCreditLimit) {
            $labels['credit_limit'] = __('admin.customers.fields.credit_limit');
            $labels['credit_limit_hint'] = __('admin.customers.fields.credit_limit_hint');
        }

        return Inertia::render($customer->exists ? 'Customers/Edit' : 'Customers/Create', [
            'title' => $customer->exists
                ? __('admin.customers.edit_title')
                : __('admin.customers.create_title'),
            'record' => $record,
            'canSetCreditLimit' => $canSetCreditLimit,
            'urls' => [
                'store' => $customer->exists ? null : route('customers.store'),
                'update' => $customer->exists ? route('customers.update', $customer) : null,
                'index' => route('customers.index'),
            ],
            'labels' => $labels,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filteredData(StoreCustomerRequest|UpdateCustomerRequest $request): array
    {
        $data = $request->validated();

        if (! $request->user()->can('customers.credit_limit')) {
            unset($data['credit_limit']);
        }

        if ($request->has('is_active')) {
            $data['is_active'] = (bool) $data['is_active'];
        } else {
            unset($data['is_active']);
        }

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function dueCollectionMethods(): array
    {
        $options = [];

        foreach (PaymentMethod::dueCollectionValues() as $value) {
            $options[$value] = __('admin.enums.'.$value);
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(Model $model): array
    {
        return array_intersect_key($model->getAttributes(), array_flip($model->getFillable()));
    }
}
