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
use App\Services\Accounting\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function __construct(private readonly VoucherService $vouchers) {}

    public function index(Request $request): View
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

        return view('admin.vouchers.index', [
            'vouchers' => $vouchers,
            'balances' => $balances,
            'search' => $search,
            'status' => $status,
            'statusOptions' => VoucherStatus::options(),
            'canIssue' => $request->user()->can('create', Voucher::class),
        ]);
    }

    public function create(Request $request): View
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

        return view('admin.vouchers.create', [
            'customerOptions' => $customerOptions,
            'selectedCustomerId' => $selectedCustomerId,
            'today' => $today,
            'defaultExpiresOn' => $this->vouchers->defaultExpiry($today),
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

    public function show(Request $request, Voucher $voucher): View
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

        return view('admin.vouchers.show', [
            'voucher' => $voucher,
            'balance' => $this->vouchers->balance($voucher),
            'hasRedemptions' => $hasRedemptions,
            'canCancel' => $request->user()->can('cancel', $voucher) && $voucher->isActive() && ! $hasRedemptions,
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
