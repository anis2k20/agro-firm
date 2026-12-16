<?php

namespace App\Actions\Usage;

use App\Models\Expense;
use App\Services\Accounting\MoneyMath;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordExpense
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Expense
    {
        return DB::transaction(function () use ($data): Expense {
            $isShared = (bool) ($data['is_shared'] ?? false);
            $amount = (string) $data['amount'];
            $allocations = [];

            if ($isShared) {
                $percentTotal = '0.00';

                foreach ((array) ($data['allocations'] ?? []) as $row) {
                    $percent = (string) $row['percent'];
                    $percentTotal = MoneyMath::add($percentTotal, $percent, MoneyMath::MONEY_SCALE);

                    if (bccomp($percentTotal, '100', MoneyMath::MONEY_SCALE) > 0) {
                        throw ValidationException::withMessages([
                            'allocations' => __('admin.expenses.errors.percent_sum'),
                        ]);
                    }

                    $allocations[] = [
                        'sector' => (string) $row['sector'],
                        'percent' => $percent,
                        'amount' => MoneyMath::money(
                            MoneyMath::div(
                                MoneyMath::mul($amount, $percent, 6),
                                '100',
                                6,
                            ),
                        ),
                    ];
                }
            }

            $expense = Expense::create([
                'category' => $data['category'],
                'expense_date' => $data['expense_date'],
                'amount' => $amount,
                'description' => $data['description'],
                'livestock_unit_id' => $isShared ? null : (int) $data['livestock_unit_id'],
                'is_shared' => $isShared,
                'created_by' => auth()->id(),
            ]);

            foreach ($allocations as $allocation) {
                $expense->allocations()->create($allocation);
            }

            $payload = $this->auditPayload($expense);
            $payload['allocations'] = $allocations;

            AuditLogger::log(
                'expenses.created',
                $expense,
                [],
                $payload,
            );

            return $expense->load('allocations');
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(Model $model): array
    {
        return array_intersect_key($model->getAttributes(), array_flip($model->getFillable()));
    }
}
