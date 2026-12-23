<?php

namespace Tests\Feature;

use Tests\TestCase;

class M0ConfigurationTest extends TestCase
{
    public function test_timezone_locale_and_fallback_are_configured(): void
    {
        $this->assertSame('Asia/Dhaka', config('app.timezone'));
        $this->assertSame('bn', config('app.locale'));
        $this->assertSame('en', config('app.fallback_locale'));
    }

    public function test_cors_uses_portal_url_not_wildcard(): void
    {
        $origins = config('cors.allowed_origins');

        $this->assertIsArray($origins);
        $this->assertNotContains('*', $origins);
        $this->assertSame([env('PORTAL_URL', 'http://localhost:5174')], $origins);
        $this->assertContains('api/*', config('cors.paths'));
    }

    public function test_bn_and_en_translation_files_load(): void
    {
        $this->assertSame('ঠিক আছে', __('api.success', [], 'bn'));
        $this->assertSame('OK', __('api.success', [], 'en'));
        $this->assertSame('ড্যাশবোর্ড', __('Dashboard', [], 'bn'));
        $this->assertSame('Dashboard', __('Dashboard', [], 'en'));
        $this->assertSame('The :attribute field is required.', __('validation.required', [], 'en'));
    }

    public function test_noto_sans_bengali_font_is_configured_in_both_apps(): void
    {
        $backendVite = file_get_contents(base_path('vite.config.js'));
        $backendCss = file_get_contents(resource_path('css/app.css'));
        $frontendHtml = file_get_contents(base_path('../frontend/index.html'));
        $frontendFonts = file_get_contents(base_path('../frontend/src/styles/fonts.css'));

        $this->assertStringContainsString('Noto Sans Bengali', $backendVite);
        $this->assertStringContainsString('Noto Sans Bengali', $backendCss);
        $this->assertStringContainsString('Noto Sans Bengali', $frontendFonts);
        $this->assertStringNotContainsString('fonts.bunny.net', $frontendHtml);
        $this->assertFileExists(base_path('../frontend/src/assets/fonts/noto-sans-bengali-400.ttf'));
        $this->assertFileExists(base_path('../frontend/src/assets/fonts/noto-sans-bengali-700.ttf'));
        $this->assertStringContainsString('theme.css', $backendCss);
    }
}
