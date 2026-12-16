<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCustomerRequest;
use App\Http\Requests\Admin\UpdateCustomerRequest;
use App\Models\Customer;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerController extends Controller
{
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

        if ($customer->sales()->exists()) {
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
     * @return array<string, mixed>
     */
    private function auditPayload(Model $model): array
    {
        return array_intersect_key($model->getAttributes(), array_flip($model->getFillable()));
    }
}
