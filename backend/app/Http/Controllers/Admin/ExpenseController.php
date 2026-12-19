<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Usage\RecordExpense;
use App\Actions\Usage\VoidExpense;
use App\Enums\ExpenseCategory;
use App\Enums\SpeciesCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExpenseRequest;
use App\Http\Requests\Admin\VoidExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseAllocation;
use App\Models\LivestockUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ExpenseController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Expense::class);

        $user = $request->user();
        $canVoid = $user->can('rows.void');

        $expenses = Expense::query()
            ->with(['allocations', 'livestockUnit'])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Expenses/Index', [
            'title' => __('admin.expenses.title'),
            'hint' => __('admin.expenses.create_hint'),
            'records' => $expenses->through(function (Expense $expense) use ($canVoid): array {
                $unit = $expense->livestockUnit;
                $isVoided = $expense->isVoided();

                $row = [
                    'id' => $expense->getKey(),
                    'expense_date' => $expense->expense_date?->format('d/m/Y'),
                    'category' => $expense->category?->value,
                    'category_label' => $expense->category?->label(),
                    'amount' => $expense->amount,
                    'description' => $expense->description,
                    'is_shared' => (bool) $expense->is_shared,
                    'allocated_total' => $expense->allocatedTotal(),
                    'unallocated' => $expense->unallocatedAmount(),
                    'allocations' => $expense->allocations->map(fn (ExpenseAllocation $allocation): array => [
                        'sector' => $allocation->sector?->value,
                        'sector_label' => $allocation->sector?->label(),
                        'percent' => $allocation->percent,
                        'amount' => $allocation->amount,
                    ])->values()->all(),
                    'livestock_unit_code' => $unit?->code,
                    'unit_show_url' => $unit !== null ? route('livestock-units.show', $unit) : null,
                    'is_voided' => $isVoided,
                    'void_reason' => $expense->void_reason,
                    'voided_at' => $expense->voided_at?->format('d/m/Y H:i'),
                ];

                if ($canVoid && ! $isVoided) {
                    $row['void_url'] = route('expenses.void', $expense);
                }

                return $row;
            }),
            'can' => [
                'manage' => $user->can('expenses.manage'),
                'void' => $canVoid,
            ],
            'urls' => [
                'index' => route('expenses.index'),
                'create' => route('expenses.create'),
            ],
            'labels' => [
                'new' => __('admin.expenses.new'),
                'empty' => __('admin.expenses.empty'),
                'actions' => __('admin.common.actions'),
                'active' => __('admin.common.active'),
                'cancel' => __('admin.common.cancel'),
                'previous' => __('admin.common.previous'),
                'next' => __('admin.common.next'),
                'expense_date' => __('admin.expenses.fields.expense_date'),
                'category' => __('admin.expenses.fields.category'),
                'amount' => __('admin.expenses.fields.amount'),
                'description' => __('admin.expenses.fields.description'),
                'livestock_unit' => __('admin.expenses.fields.livestock_unit'),
                'shared' => __('admin.expenses.fields.shared'),
                'direct' => __('admin.expenses.fields.direct'),
                'allocated_total' => __('admin.expenses.fields.allocated_total'),
                'unallocated' => __('admin.expenses.fields.unallocated'),
                'status' => __('admin.expenses.fields.status'),
                'voided' => __('admin.expenses.fields.voided'),
                'void_reason' => __('admin.expenses.fields.void_reason'),
                'void_action' => __('admin.expenses.fields.void_action'),
            ],
        ]);
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', Expense::class);

        return Inertia::render('Expenses/Create', [
            'title' => __('admin.expenses.create_title'),
            'hint' => __('admin.expenses.create_hint'),
            'options' => [
                'units' => LivestockUnit::query()->orderBy('code')->pluck('code', 'id')->all(),
                'categories' => ExpenseCategory::options(),
                'sectors' => SpeciesCategory::options(),
            ],
            'today' => now()->toDateString(),
            'urls' => [
                'store' => route('expenses.store'),
                'index' => route('expenses.index'),
            ],
            'labels' => [
                'details' => __('admin.expenses.sections.details'),
                'allocations' => __('admin.expenses.sections.allocations'),
                'category' => __('admin.expenses.fields.category'),
                'expense_date' => __('admin.expenses.fields.expense_date'),
                'amount' => __('admin.expenses.fields.amount'),
                'description' => __('admin.expenses.fields.description'),
                'livestock_unit' => __('admin.expenses.fields.livestock_unit'),
                'is_shared' => __('admin.expenses.fields.is_shared'),
                'is_shared_hint' => __('admin.expenses.fields.is_shared_hint'),
                'sector' => __('admin.expenses.fields.sector'),
                'percent' => __('admin.expenses.fields.percent'),
                'none' => __('admin.common.none'),
                'save' => __('admin.common.save'),
                'cancel' => __('admin.common.cancel'),
                'back' => __('admin.common.back'),
            ],
        ]);
    }

    public function store(StoreExpenseRequest $request, RecordExpense $action): RedirectResponse
    {
        $this->authorize('create', Expense::class);

        $action->handle($request->validated());

        return redirect()
            ->route('expenses.index')
            ->with('status', __('admin.messages.expense_created'));
    }

    public function void(
        VoidExpenseRequest $request,
        Expense $expense,
        VoidExpense $action,
    ): RedirectResponse {
        $this->authorize('void', $expense);

        $action->handle($expense, $request->validated()['void_reason']);

        return redirect()
            ->route('expenses.index')
            ->with('status', __('admin.messages.expense_voided'));
    }
}
