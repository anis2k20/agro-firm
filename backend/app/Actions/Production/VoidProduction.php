<?php

namespace App\Actions\Production;

use App\Models\ProductLot;
use App\Models\Production;
use App\Services\Accounting\LotService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class VoidProduction
{
    public function __construct(private readonly LotService $lots) {}

    public function handle(Production $production, string $reason): Production
    {
        return DB::transaction(function () use ($production, $reason): Production {
            $locked = Production::query()
                ->whereKey($production->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->voided_at !== null) {
                throw ValidationException::withMessages([
                    'production' => __('admin.productions.errors.already_voided'),
                ]);
            }

            $oldValues = $this->auditPayload($locked);

            $lots = ProductLot::query()
                ->where('production_id', $locked->getKey())
                ->lockForUpdate()
                ->get();

            foreach ($lots as $lot) {
                if (! $this->lots->isUntouched($lot)) {
                    throw ValidationException::withMessages([
                        'production' => __('admin.productions.errors.lot_consumed'),
                    ]);
                }
            }

            foreach ($lots as $lot) {
                $this->lots->reverse($lot);
            }

            $locked->voided_at = now();
            $locked->void_reason = $reason;
            $locked->voided_by = auth()->id();
            $locked->save();

            AuditLogger::log(
                'productions.voided',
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
