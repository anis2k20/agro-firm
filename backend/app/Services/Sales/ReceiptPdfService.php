<?php

namespace App\Services\Sales;

use App\Models\Sale;
use App\Models\Setting;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Renders the existing print-optimized receipt Blade view to PDF through
 * headless Chromium. Chromium is used because it shapes Bangla conjuncts
 * correctly; the HTML is self-contained with local CSS inlined.
 */
final class ReceiptPdfService
{
    private const CHROME_BINARY = '/usr/bin/google-chrome';

    public function render(Sale $sale, string $format): string
    {
        $settings = Setting::allValues();
        $html = view('print.sales.receipt', [
            'sale' => $sale,
            'format' => $format === 'thermal' ? 'thermal' : 'a4',
            'farmName' => $settings['farm_name'] ?? config('app.name'),
            'farmAddress' => $settings['address'] ?? null,
            'farmPhone' => $settings['phone'] ?? null,
            'receiptFooter' => $settings['receipt_footer'] ?? null,
        ])->render();

        $html = $this->inlineStylesheet($html);
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;

        $token = Str::uuid()->toString();
        $baseDir = storage_path('app/private/tmp/receipts');
        $userDataDir = $baseDir.'/chrome-'.$token;
        $htmlPath = $baseDir.'/receipt-'.$token.'.html';
        $pdfPath = $baseDir.'/receipt-'.$token.'.pdf';

        File::ensureDirectoryExists($baseDir, 0700);

        try {
            if (file_put_contents($htmlPath, $html) === false) {
                throw new RuntimeException('Could not write receipt HTML.');
            }
            chmod($htmlPath, 0600);

            $command = [
                self::CHROME_BINARY,
                '--headless',
                '--no-sandbox',
                '--disable-gpu',
                '--disable-dev-shm-usage',
                '--disable-extensions',
                '--disable-background-networking',
                '--no-first-run',
                '--no-default-browser-check',
                '--hide-scrollbars',
                '--no-pdf-header-footer',
                '--run-all-compositor-stages-before-draw',
                '--virtual-time-budget=5000',
                '--user-data-dir='.$userDataDir,
                '--print-to-pdf='.$pdfPath,
                'file://'.$htmlPath,
            ];

            $process = new Process($command, base_path(), null, null, 60);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException('Chromium could not generate the receipt PDF.');
            }

            if (! is_file($pdfPath) || ! str_starts_with((string) file_get_contents($pdfPath, false, null, 0, 5), '%PDF-')) {
                throw new RuntimeException('Generated receipt PDF was invalid.');
            }

            $contents = file_get_contents($pdfPath);

            if ($contents === false || $contents === '') {
                throw new RuntimeException('Generated receipt PDF was empty.');
            }

            return $contents;
        } finally {
            $this->removePath($htmlPath);
            $this->removePath($pdfPath);
            $this->removePath($userDataDir);
        }
    }

    private function inlineStylesheet(string $html): string
    {
        $cssPath = public_path('css/admin.css');

        if (! is_file($cssPath)) {
            return $html;
        }

        $css = (string) file_get_contents($cssPath);
        $themePath = public_path('css/theme.css');

        if (! is_file($themePath)) {
            throw new RuntimeException('Theme stylesheet was not found.');
        }

        $theme = file_get_contents($themePath);

        if ($theme === false) {
            throw new RuntimeException('Theme stylesheet could not be read.');
        }

        $css = $theme."\n".str_replace("@import url('./theme.css');", '', $css);
        $style = '<style>'.$css.'</style>';

        $replaced = preg_replace(
            '/<link\b[^>]*href="[^"]*admin\.css"[^>]*>/i',
            $style,
            $html,
            1,
        );

        return $replaced ?? $html;
    }

    private function removePath(string $path): void
    {
        if (! file_exists($path) && ! is_link($path)) {
            return;
        }

        if (is_file($path) || is_link($path)) {
            @unlink($path);

            return;
        }

        $entries = scandir($path);

        if ($entries !== false) {
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }

                $this->removePath($path.DIRECTORY_SEPARATOR.$entry);
            }
        }

        @rmdir($path);
    }
}
