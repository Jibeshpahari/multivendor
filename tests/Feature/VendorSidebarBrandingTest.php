<?php

namespace Tests\Feature;

use App\Models\Admin\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorSidebarBrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_sidebar_uses_the_configured_site_logo_and_title(): void
    {
        SiteSetting::set('site_title', 'Example Site');
        SiteSetting::set('site_logo', 'site/logo.svg');
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee(asset('storage/site/logo.svg'))
            ->assertSee('alt="Example Site"', false);
    }
}
