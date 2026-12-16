<?php

namespace App\Actions\Stock;

use App\Models\Item;
use App\Models\Purchase;
use App\Services\Accounting\ItemStockService;
use App\Services\Accounting\MoneyMath;
use App\Services\Accounting\NumberGenerator;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordPurchase
{
    public function __construct(
        private readonly ItemStockService $stock,
        private readonly NumberGenerator $numbers,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Purchase
    {
        return DB::transaction(function () use ($data): Purchase {
            /** @var list<array{item_id: int, quantity: string, unit_price: string, line_total: string}> $lines */
            $lines = [];
            $itemIds = [];

            foreach ($data['items'] as $row) {
                $quantity = (string) $row['quantity'];
                $unitPrice = (string) $row['unit_price'];

                $lines[] = [
                    'item_id' => (int) $row['item_id'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => MoneyMath::money(MoneyMath::mul($quantity, $unitPrice, 8)),
                ];

                $itemIds[] = (int) $row['item_id'];
            }

            $itemIds = array_values(array_unique($itemIds));
            sort($itemIds);

            $items = Item::query()
                ->whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($items->count() !== count($itemIds)) {
                throw ValidationException::withMessages([
                    'items' => __('admin.purchases.errors.unknown_item'),
                ]);
            }

            $total = '0.00';
            foreach ($lines as $line) {
                $total = MoneyMath::add($total, $line['line_total'], MoneyMath::MONEY_SCALE);
            }

            $purchase = Purchase::create([
                'purchase_no' => $this->numbers->next('PUR', (string) $data['purchased_on']),
                'supplier_id' => (int) $data['supplier_id'],
                'purchased_on' => $data['purchased_on'],
                'total' => $total,
                'paid_amount' => $data['paid_amount'] ?? '0.00',
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($lines as $line) {
                $purchase->items()->create([
                    'item_id' => $line['item_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'line_total' => $line['line_total'],
                ]);

                /** @var Item $item */
                $item = $items->get($line['item_id']);

                $this->stock->recordInflow(
                    $item,
                    $line['quantity'],
                    $line['unit_price'],
                    (string) $data['purchased_on'],
                    $purchase,
                );
            }

            AuditLogger::log(
                'purchases.created',
                $purchase,
                [],
                $this->auditPayload($purchase),
            );

            return $purchase;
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
