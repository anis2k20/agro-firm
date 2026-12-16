<?php

namespace App\Actions\Usage;

use App\Models\Expense;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VoidExpense
{
    public function handle(Expense $expense, string $reason): Expense
    {
        return DB::transaction(function () use ($expense, $reason): Expense {
            $locked = Expense::query()
                ->whereKey($expense->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->voided_at !== null) {
                throw ValidationException::withMessages([
                    'void_reason' => __('admin.expenses.errors.already_voided'),
                ]);
            }

            $oldValues = $this->auditPayload($locked);

            $locked->voided_at = now();
            $locked->void_reason = $reason;
            $locked->voided_by = auth()->id();
            $locked->save();

            AuditLogger::log(
                'expenses.voided',
                $locked,
                $oldValues,
                $this->auditPayload($locked),
            );

            return $locked;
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
