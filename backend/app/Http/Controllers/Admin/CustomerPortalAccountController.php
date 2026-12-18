<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetPortalAccountRequest;
use App\Http\Requests\Admin\StorePortalAccountRequest;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerPortalAccountController extends Controller
{
    public function store(StorePortalAccountRequest $request, Customer $customer): RedirectResponse
    {
        $this->authorize('managePortalAccount', $customer);

        $data = $request->validated();

        DB::transaction(function () use ($customer, $data): void {
            Customer::query()->whereKey($customer->getKey())->lockForUpdate()->firstOrFail();

            if ($customer->portalAccount()->exists()) {
                throw ValidationException::withMessages([
                    'account' => __('admin.customers.portal.account_exists'),
                ]);
            }

            /** @var CustomerAccount $account */
            $account = $customer->portalAccount()->create([
                'phone' => $data['phone'],
                'password' => $data['password'],
                'is_active' => true,
            ]);

            AuditLogger::log(
                'portal_accounts.created',
                $account,
                [],
                $this->auditPayload($account),
            );
        });

        return redirect()
            ->route('customers.show', $customer)
            ->with('status', __('admin.messages.portal_account_created'));
    }

    public function reset(ResetPortalAccountRequest $request, Customer $customer): RedirectResponse
    {
        $this->authorize('managePortalAccount', $customer);

        $data = $request->validated();

        DB::transaction(function () use ($customer, $data): void {
            $account = $customer->portalAccount()->lockForUpdate()->firstOrFail();
            $oldValues = $this->auditPayload($account);

            $account->password = $data['password'];
            $account->save();
            $account->tokens()->delete();
            $account->refresh();

            AuditLogger::log(
                'portal_accounts.password_reset',
                $account,
                $oldValues,
                $this->auditPayload($account),
            );
        });

        return redirect()
            ->route('customers.show', $customer)
            ->with('status', __('admin.messages.portal_account_reset'));
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(CustomerAccount $account): array
    {
        return [
            'customer_id' => $account->customer_id,
            'phone' => $account->phone,
            'is_active' => (bool) $account->is_active,
        ];
    }
}
