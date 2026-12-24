<?php

namespace Tests\Feature;

use App\Models\Admin\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSetting::set('site_title', 'Example Site');
    }

    public function test_vendor_login_validation_errors_are_shown_for_each_field(): void
    {
        $response = $this->from(route('vendor.login.view'))
            ->followingRedirects()
            ->post(route('vendor.login.post'), [
                'email' => '',
                'password' => '',
            ]);

        $response->assertOk()
            ->assertSee('Email is required.')
            ->assertSee('Password is required.')
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_vendor_can_log_in_using_their_email(): void
    {
        $vendor = User::factory()->create([
            'role' => 'vendor',
            'status' => 'active',
        ]);

        $response = $this->post(route('vendor.login.post'), [
            'email' => $vendor->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('vendor.dashboard'));
        $this->assertAuthenticatedAs($vendor);
    }

    public function test_vendor_id_is_rejected_when_email_is_required(): void
    {
        $response = $this->from(route('vendor.login.view'))
            ->followingRedirects()
            ->post(route('vendor.login.post'), [
                'email' => 'not-an-email',
                'password' => 'password',
            ]);

        $response->assertOk()
            ->assertSee('Enter a valid email address.')
            ->assertDontSee('The provided credentials are incorrect.');
    }

    public function test_invalid_credentials_show_the_backend_error(): void
    {
        $response = $this->from(route('vendor.login.view'))
            ->followingRedirects()
            ->post(route('vendor.login.post'), [
                'email' => 'vendor@example.com',
                'password' => 'incorrect-password',
            ]);

        $response->assertOk()
            ->assertSee('The provided credentials are incorrect.');
    }
}
