<?php

namespace Tests\Feature\Inertia;

use Tests\TestCase;

class AdminBladeCleanupTest extends TestCase
{
    public function test_only_the_inertia_root_and_receipt_print_views_remain(): void
    {
        $views = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && str_ends_with($file->getFilename(), '.blade.php')) {
                $views[] = ltrim(str_replace(resource_path('views'), '', $file->getPathname()), DIRECTORY_SEPARATOR);
            }
        }

        sort($views);
        $this->assertSame([
            'app.blade.php',
            'print/sales/receipt.blade.php',
        ], $views);
    }

    public function test_controllers_only_render_the_receipt_print_blade_view(): void
    {
        $viewCalls = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(app_path('Http/Controllers'), \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if (! $file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());

            if (preg_match_all('/\bview\s*\(/', $contents, $matches)) {
                $viewCalls[str_replace(app_path('Http/Controllers').DIRECTORY_SEPARATOR, '', $file->getPathname())] = count($matches[0]);
            }
        }

        $this->assertSame(['Admin/SaleController.php' => 1], $viewCalls);
        $this->assertStringContainsString("view('print.sales.receipt'", (string) file_get_contents(app_path('Http/Controllers/Admin/SaleController.php')));
        $this->assertStringContainsString("view('print.sales.receipt'", (string) file_get_contents(app_path('Services/Sales/ReceiptPdfService.php')));
    }

    public function test_legacy_admin_assets_are_not_referenced(): void
    {
        $this->assertFileDoesNotExist(public_path('js/chart.umd.min.js'));

        $print = (string) file_get_contents(resource_path('views/print/sales/receipt.blade.php'));
        $adminJs = (string) file_get_contents(public_path('js/admin.js'));

        $this->assertStringContainsString('data-print', $print);
        $this->assertStringContainsString('window.print()', $adminJs);
        $this->assertStringNotContainsString('chart.umd.min.js', $print);
    }
}
