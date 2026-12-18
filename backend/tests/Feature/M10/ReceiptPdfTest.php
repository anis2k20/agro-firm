<?php

namespace Tests\Feature\M10;

use App\Enums\ProductKind;
use App\Enums\StockMode;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\Process;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class ReceiptPdfTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('bn');
    }

    public function test_guest_is_redirected_and_worker_cannot_download_a_receipt_pdf(): void
    {
        $sale = $this->createSale();
        $url = route('sales.receipt.pdf', ['sale' => $sale, 'format' => 'a4']);

        $this->get($url)->assertRedirect(route('login'));

        $worker = $this->userWithRole('worker');
        $this->actingAs($worker)->get($url)->assertForbidden();
    }

    public function test_authorized_receipt_pdf_renders_bangla_conjuncts_and_sale_totals(): void
    {
        if (! is_file('/usr/bin/google-chrome') || ! is_file('/usr/bin/pdftotext')) {
            $this->markTestSkipped('Chromium and pdftotext are required for the PDF render test.');
        }

        $owner = $this->userWithRole('owner');
        $sale = $this->createSale();

        Setting::query()->updateOrCreate(
            ['key' => 'farm_name'],
            ['value' => 'শ্রমিক ক্ষেত'],
        );
        Setting::query()->updateOrCreate(
            ['key' => 'address'],
            ['value' => 'ঢাকা, বাংলাদেশ'],
        );

        $response = $this->actingAs($owner)->get(route('sales.receipt.pdf', [
            'sale' => $sale,
            'format' => 'a4',
        ]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'attachment; filename="receipt-INV-PDF-001.pdf"',
            (string) $response->headers->get('Content-Disposition'),
        );
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $contents = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF-', $contents);

        $path = tempnam(sys_get_temp_dir(), 'afms-pdf-test-');
        $this->assertNotFalse($path);
        file_put_contents($path, $contents);

        try {
            $process = new Process(['/usr/bin/pdftotext', $path, '-']);
            $process->run();

            $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
            $text = $process->getOutput();

            $this->assertStringContainsString('শ্রমিক', $text);
            $this->assertStringContainsString('ক্ষ', $text);
            $this->assertStringContainsString('INV-PDF-001', $text);
            $this->assertStringContainsString('1234.50', $text);
        } finally {
            @unlink($path);
        }

        $thermal = $this->actingAs($owner)->get(route('sales.receipt.pdf', [
            'sale' => $sale,
            'format' => 'thermal',
        ]));
        $thermal->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $thermal->getContent());
    }

    private function createSale(): Sale
    {
        $product = Product::factory()->create([
            'name_en' => 'Bangla Egg',
            'name_bn' => 'শ্রমিক ক্ষেত ডিম',
            'kind' => ProductKind::Egg->value,
            'stock_mode' => StockMode::Lot->value,
            'base_unit' => 'piece',
            'default_price' => '12.00',
            'is_active' => true,
        ]);

        $sale = Sale::create([
            'invoice_no' => 'INV-PDF-001',
            'customer_id' => null,
            'sold_on' => '2026-12-18',
            'subtotal' => '1234.50',
            'discount_type' => 'none',
            'discount_value' => '0.00',
            'discount_total' => '0.00',
            'total' => '1234.50',
            'paid_total' => '1234.50',
            'due_amount' => '0.00',
            'status' => 'completed',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'entered_unit' => 'piece',
            'entered_qty' => '100.000',
            'base_qty' => '100.000',
            'unit_price' => '12.345',
            'line_discount_type' => 'none',
            'line_discount_value' => '0.00',
            'line_total' => '1234.50',
            'net_total' => '1234.50',
        ]);

        return $sale;
    }
}
