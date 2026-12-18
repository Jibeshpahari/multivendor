<?php

namespace Tests\Feature;

use App\Models\Admin\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SiteBrandingSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_favicon_uses_the_configured_site_favicon(): void
    {
        SiteSetting::set('site_favicon', 'site/favicon.ico');
        URL::forceRootUrl('https://branding.example');

        $html = view('global.components.favicon')->render();

        $this->assertStringContainsString(
            'href="http://branding.example/storage/site/favicon.ico"',
            $html
        );
        $this->assertStringContainsString(
            'href="http://branding.example/storage/site/favicon-32x32.png"',
            $html
        );
        $this->assertStringContainsString(
            'href="http://branding.example/storage/site/favicon-16x16.png"',
            $html
        );
        $this->assertStringContainsString(
            'href="http://branding.example/storage/site/apple-touch-icon.png"',
            $html
        );
        $this->assertStringNotContainsString('assets/global/images/favicon.ico', $html);
    }

    public function test_admin_sidebar_uses_the_configured_site_logo(): void
    {
        SiteSetting::set('site_title', 'Example Site');
        SiteSetting::set('site_logo', 'site/logo.svg');

        $html = view('admin.layout.components.sidebar')->render();

        $this->assertStringContainsString(asset('storage/site/logo.svg'), $html);
        $this->assertStringContainsString('alt="Example Site"', $html);
    }

    public function test_admin_sidebar_errors_when_site_title_is_missing(): void
    {
        SiteSetting::set('site_title', '');

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('The site title setting is not configured.');

        view('admin.layout.components.sidebar')->render();
    }

    public function test_vendor_login_uses_the_configured_site_logo_and_title(): void
    {
        SiteSetting::set('site_title', 'Example Site');
        SiteSetting::set('site_logo', 'site/logo.svg');

        $this->get('https://branding.example' . route('vendor.login.view', [], false))
            ->assertOk()
            ->assertSee('https://branding.example/storage/site/logo.svg', false)
            ->assertSee('class="auth-site-logo"', false)
            ->assertSee('class="login-spinner"', false)
            ->assertDontSee('style=', false)
            ->assertSee('Example Site')
            ->assertDontSee('Multivendor');
    }
}
