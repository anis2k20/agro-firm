<?php

namespace Tests\Feature\M8;

use App\Actions\Sales\CreateSale;
use App\Enums\BaseUnit;
use App\Enums\ProductKind;
use App\Enums\VoucherSource;
use App\Models\Customer;
use App\Models\LivestockUnit;
use App\Models\Sale;
use App\Models\VoucherRedemption;
use App\Services\Accounting\VoucherService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsSaleData;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class VoucherConcurrencyTest extends TestCase
{
    use BuildsSaleData, CreatesM1Users, DatabaseMigrations;

    public function test_two_parallel_redemptions_of_the_same_voucher_only_let_one_succeed(): void
    {
        $owner = $this->userWithRole('owner');
        $this->actingAs($owner);

        $customer = Customer::factory()->create();
        $unit = LivestockUnit::factory()->create();
        $egg = $this->lotProduct('Egg', ProductKind::Egg, BaseUnit::Piece, null, '10.00');
        $this->lot($egg, $unit, '200', '2026-12-01');

        $voucher = app(VoucherService::class)->issue(
            $customer,
            '500.00',
            '2026-12-15',
            VoucherSource::Manual,
        );

        $action = app(CreateSale::class);
        $payload = $this->salePayload(
            [$this->saleItemPayload($egg, 'piece', '30', '10.00')],
            [
                'customer_id' => $customer->id,
                'sold_on' => '2026-12-16',
                'payments' => [[
                    'method' => 'voucher',
                    'amount' => '300.00',
                    'voucher_code' => $voucher->code,
                ]],
            ],
        );

        config(['database.connections.secondary' => config('database.connections.mysql')]);
        DB::purge('secondary');
        DB::connection('secondary')->statement('SET SESSION innodb_lock_wait_timeout = 1');

        DB::beginTransaction();

        try {
            $first = $action->handle($payload);
            $this->assertSame('300.00', $first->total);
            $this->assertSame('200.00', app(VoucherService::class)->balance($voucher->fresh()));

            config(['database.default' => 'secondary']);
            DB::purge('secondary');

            $blockedByRowLock = false;

            try {
                // The first sale still holds the customer and voucher row locks.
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
                'The second redemption must wait on the customer/voucher row locks.',
            );
        } finally {
            DB::commit();
        }

        $this->assertSame('200.00', app(VoucherService::class)->balance($voucher->fresh()));
        $this->assertSame(1, VoucherRedemption::query()->count());
        $this->assertSame(1, Sale::query()->count());

        try {
            $action->handle($payload);
            $this->fail('The second redemption must fail once the voucher balance is insufficient.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payments.0.voucher_code', $exception->errors());
        }

        $this->assertSame('200.00', app(VoucherService::class)->balance($voucher->fresh()));
        $this->assertSame(1, VoucherRedemption::query()->count());
        $this->assertSame(1, Sale::query()->count());
    }
}
