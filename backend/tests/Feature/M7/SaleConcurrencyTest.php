<?php

namespace Tests\Feature\M7;

use App\Actions\Sales\CreateSale;
use App\Enums\BaseUnit;
use App\Enums\ProductKind;
use App\Models\LivestockUnit;
use App\Models\Sale;
use App\Models\SaleItemAllocation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class SaleConcurrencyTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, DatabaseMigrations;

    public function test_two_parallel_sales_are_serialized_and_never_oversell_a_lot(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner);

        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $lot = $this->lot($egg, $unit, '150', '2026-12-01');

        $action = app(CreateSale::class);
        $payload = $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '120', '10.00')],
            [
                'sold_on' => '2026-12-16',
                'payments' => [$this->salePaymentPayload('cash', '1200.00')],
            ],
        );

        config(['database.connections.secondary' => config('database.connections.mysql')]);
        DB::purge('secondary');
        DB::connection('secondary')->statement('SET SESSION innodb_lock_wait_timeout = 1');

        DB::beginTransaction();

        try {
            $first = $action->handle($payload);
            $this->assertSame('120.000', $first->items()->firstOrFail()->base_qty);

            config(['database.default' => 'secondary']);
            DB::purge('secondary');

            $blockedByRowLock = false;

            try {
                // The first sale still holds the product and lot locks, so this
                // must wait and fail instead of reading the stale balance of 150.
                $action->handle($payload);
            } catch (QueryException $exception) {
                $blockedByRowLock = true;
                $this->assertStringContainsString('1205', $exception->getMessage());
            } finally {
                config(['database.default' => 'mysql']);
                DB::purge('secondary');
            }

            $this->assertTrue(
                $blockedByRowLock,
                'The parallel sale must wait on the product/lot row locks.',
            );
        } finally {
            DB::commit();
        }

        $this->assertSame('30.000', $lot->fresh()->quantity_remaining);
        $this->assertSame(1, Sale::query()->count());

        try {
            $action->handle($payload);
            $this->fail('The second sale must be rejected once the lot stock is insufficient.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.entered_qty', $exception->errors());
        }

        $this->assertSame('30.000', $lot->fresh()->quantity_remaining);
        $this->assertSame(1, Sale::query()->count());
        $this->assertSame(1, SaleItemAllocation::query()->where('product_lot_id', $lot->id)->count());
    }
}
