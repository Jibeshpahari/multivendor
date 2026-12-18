<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_can_log_out(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);

        $response = $this->actingAs($vendor)->post(route('vendor.logout'));

        $response->assertRedirect(route('vendor.login.view'));
        $this->assertGuest();
    }

    public function test_non_vendor_cannot_use_vendor_logout(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('vendor.logout'));

        $response->assertForbidden();
        $this->assertAuthenticatedAs($admin);
    }
}
