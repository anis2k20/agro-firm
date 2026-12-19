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
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerLedgerService $ledger,
        private readonly VoucherService $vouchers,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Customer::class);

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

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $search,
            'canManage' => $request->user()->can('customers.manage'),
            'canSeeCreditLimit' => $request->user()->can('customers.credit_limit'),
            'canDelete' => $request->user()->can('customers.manage'),
        ]);
    }

    public function create(): View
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

    public function show(Customer $customer, Request $request): View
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
            ->with('creator')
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
        $user = $request->user();
        $portalAccount = $customer->portalAccount()->first();

        return view('admin.customers.show', [
            'customer' => $customer,
            'sales' => $sales,
            'ledgerEntries' => $ledgerEntries,
            'vouchers' => $vouchers,
            'voucherBalances' => $voucherBalances,
            'saleOutstanding' => $saleOutstanding,
            'currentDue' => $currentDue,
            'voucherBalance' => $this->vouchers->customerBalance($customer),
            'portalAccount' => $portalAccount,
            'canManagePortalAccount' => $user->can('managePortalAccount', $customer),
            'today' => now()->toDateString(),
            'paymentMethodOptions' => $this->dueCollectionMethods(),
            'canSeeCreditLimit' => $user->can('customers.credit_limit'),
            'canCollectDue' => $user->can('collectDue', $customer) && bccomp($currentDue, '0', 2) > 0,
            'canIssueVoucher' => $user->can('create', Voucher::class),
            'canAdjustLedger' => $user->can('adjustLedger', $customer),
            'canViewVouchers' => $user->can('vouchers.view'),
        ]);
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

    public function edit(Customer $customer): View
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

    private function formView(Customer $customer): View
    {
        return view('admin.customers.form', [
            'customer' => $customer,
            'title' => $customer->exists
                ? __('admin.customers.edit_title')
                : __('admin.customers.create_title'),
            'canSetCreditLimit' => request()->user()->can('customers.credit_limit'),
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
