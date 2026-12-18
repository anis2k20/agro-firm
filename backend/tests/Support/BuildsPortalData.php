<?php

namespace Tests\Support;

use App\Enums\BaseUnit;
use App\Enums\PortalVisibility;
use App\Enums\ProductKind;
use App\Enums\StockMode;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Str;

trait BuildsPortalData
{
    protected function createPortalCustomer(array $attributes = []): Customer
    {
        return Customer::factory()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createPortalAccount(Customer $customer, array $attributes = []): CustomerAccount
    {
        return CustomerAccount::create(array_merge([
            'customer_id' => $customer->getKey(),
            'phone' => $customer->phone ?? '017'.random_int(10000000, 99999999),
            'password' => 'secret123',
            'is_active' => true,
            'last_login_at' => null,
        ], $attributes));
    }

    /**
     * @param  list<string>  $abilities
     */
    protected function portalToken(CustomerAccount $account, array $abilities = ['portal']): string
    {
        return $account->createToken('portal', $abilities)->plainTextToken;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $itemAttributes
     */
    protected function createPortalSale(
        Customer $customer,
        array $attributes = [],
        array $itemAttributes = [],
        ?Product $product = null,
    ): Sale {
        $product ??= Product::factory()->create([
            'name_bn' => 'ডিম',
            'name_en' => 'Egg',
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => BaseUnit::Piece->value,
            'unit_options' => null,
            'default_price' => '12.00',
            'portal_visibility' => PortalVisibility::Quantity->value,
            'is_active' => true,
        ]);

        $sale = Sale::create(array_merge([
            'invoice_no' => 'INV-'.strtoupper(Str::random(8)),
            'customer_id' => $customer->getKey(),
            'sold_on' => '2026-12-15',
            'subtotal' => '300.00',
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => '300.00',
            'paid_total' => '0.00',
            'due_amount' => '300.00',
            'status' => 'completed',
            'cancelled_at' => null,
            'cancel_reason' => null,
            'withdrawal_overridden' => false,
            'notes' => null,
            'created_by' => null,
        ], $attributes));

        SaleItem::create(array_merge([
            'sale_id' => $sale->getKey(),
            'product_id' => $product->getKey(),
            'entered_unit' => 'dozen',
            'entered_qty' => '2.000',
            'base_qty' => '24.000',
            'weight_kg' => null,
            'unit_price' => '12.50',
            'line_discount_type' => 'none',
            'line_discount_value' => '0.00',
            'line_total' => '300.00',
            'net_total' => '300.00',
            'livestock_unit_id' => null,
        ], $itemAttributes));

        return $sale;
    }

    protected function createPortalPayment(Sale $sale, Customer $customer, array $attributes = []): Payment
    {
        return Payment::create(array_merge([
            'sale_id' => $sale->getKey(),
            'customer_id' => $customer->getKey(),
            'type' => 'sale_payment',
            'method' => 'cash',
            'amount' => '120.00',
            'paid_on' => '2026-12-15',
            'reference' => null,
            'reversed_at' => null,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function assertNoForbiddenKeys(array $payload): void
    {
        $keys = [];
        $this->collectKeys($payload, $keys);
        $forbidden = [
            'cost',
            'unit_cost',
            'total_cost',
            'profit',
            'livestock_unit_id',
            'supplier',
            'created_by',
        ];

        foreach ($forbidden as $key) {
            $this->assertNotContains($key, $keys, "Forbidden key [{$key}] leaked in portal response.");
        }
    }

    /**
     * @param  array<int, string>  $keys
     */
    private function collectKeys(mixed $value, array &$keys): void
    {
        if (! is_array($value)) {
            return;
        }

        foreach ($value as $key => $child) {
            if (is_string($key)) {
                $keys[] = $key;
            }

            $this->collectKeys($child, $keys);
        }
    }
}
