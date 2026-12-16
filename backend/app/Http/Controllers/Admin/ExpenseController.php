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
use App\Models\LivestockUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Expense::class);

        $expenses = Expense::query()
            ->with(['allocations', 'livestockUnit', 'voider'])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.expenses.index', [
            'expenses' => $expenses,
            'canManage' => $request->user()->can('expenses.manage'),
            'canVoid' => $request->user()->can('rows.void'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Expense::class);

        return view('admin.expenses.create', [
            'unitOptions' => LivestockUnit::query()->orderBy('code')->pluck('code', 'id')->all(),
            'categoryOptions' => ExpenseCategory::options(),
            'sectorOptions' => SpeciesCategory::options(),
            'today' => now()->toDateString(),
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
