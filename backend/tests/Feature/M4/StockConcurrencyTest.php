<?php

namespace Tests\Feature\M4;

use App\Models\Item;
use App\Models\ItemStockMovement;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\Accounting\ItemStockService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_two_parallel_consumes_are_serialized_and_never_oversell(): void
    {
        $item = Item::factory()->create([
            'name_en' => 'Layer feed',
            'reorder_level' => '0.000',
        ]);
        $supplier = Supplier::factory()->create();
        $purchase = Purchase::factory()->create(['supplier_id' => $supplier->id]);

        $stock = app(ItemStockService::class);
        $today = now()->toDateString();

        $stock->recordInflow($item, '100.000', '10.0000', $today, $purchase);

        config(['database.connections.secondary' => config('database.connections.mysql')]);
        DB::purge('secondary');
        DB::connection('secondary')->statement('SET SESSION innodb_lock_wait_timeout = 1');

        DB::beginTransaction();

        try {
            $first = $stock->consume($item, '60.000', $today, $purchase);
            $this->assertSame('40.000', $first['remaining_quantity']);

            config(['database.default' => 'secondary']);
            DB::purge('secondary');

            $blockedByRowLock = false;

            try {
                // The first consume still holds the item row lock, so this must wait
                // and then fail instead of reading the stale balance of 100.
                $stock->consume(
                    Item::query()->findOrFail($item->getKey()),
                    '60.000',
                    $today,
                    $purchase,
                );
            } catch (QueryException $exception) {
                $blockedByRowLock = true;
                $this->assertStringContainsString('1205', $exception->getMessage());
            } finally {
                config(['database.default' => 'mysql']);
                DB::purge('secondary');
            }

            $this->assertTrue(
                $blockedByRowLock,
                'The parallel consume must wait on the item row lock.',
            );
        } finally {
            DB::commit();
        }

        $this->assertSame('40.000', $stock->currentQuantity($item));

        try {
            $stock->consume($item, '60.000', $today, $purchase);
            $this->fail('The second consume must be rejected once the stock is insufficient.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertSame('40.000', $stock->currentQuantity($item));
        $this->assertSame(2, ItemStockMovement::query()->where('item_id', $item->getKey())->count());

        foreach (ItemStockMovement::query()->where('item_id', $item->getKey())->get() as $movement) {
            $this->assertGreaterThanOrEqual(0, bccomp($movement->running_qty, '0', 3));
        }
    }
}
