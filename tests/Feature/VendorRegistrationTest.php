<?php

namespace Tests\Feature;

use App\Models\Admin\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SiteSetting::set('site_title', 'Example Site');
    }

    public function test_registration_page_uses_vendor_auth_layout_and_links_to_login(): void
    {
        $this->get(route('vendor.register.view'))
            ->assertOk()
            ->assertSee('Create your vendor account')
            ->assertSee('type="email"', false)
            ->assertSee('data-password-toggle="#password"', false)
            ->assertSee('data-password-toggle="#password_confirmation"', false)
            ->assertSee(asset('assets/vendor/css/login.css'))
            ->assertSee(route('vendor.login.view'));

        $this->get(route('vendor.login.view'))
            ->assertOk()
            ->assertSee(route('vendor.register.view'));
    }

    public function test_vendor_can_register_with_email_and_store_details(): void
    {
        $this->post(route('vendor.register.post'), [
            'name' => 'Taylor Vendor',
            'phone' => '1234567890',
            'store_name' => 'Taylor Goods',
            'email' => 'taylor@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])->assertRedirect(route('vendor.login.view'));

        $vendor = User::where('email', 'taylor@example.test')->firstOrFail();

        $this->assertSame('vendor', $vendor->role);
        $this->assertSame('pending', $vendor->status);
        $this->assertGuest();
        $this->assertDatabaseHas('vendor_profiles', [
            'user_id' => $vendor->id,
            'store_name' => 'Taylor Goods',
            'store_slug' => 'taylor-goods',
        ]);

        $this->get(route('vendor.login.view'))
            ->assertOk()
            ->assertSee('Your vendor registration was submitted.');
    }

    public function test_registration_validation_errors_are_shown_for_each_field(): void
    {
        $this->from(route('vendor.register.view'))
            ->followingRedirects()
            ->post(route('vendor.register.post'), [
                'name' => '',
                'store_name' => '',
                'email' => '',
                'phone' => '',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertOk()
            ->assertSee('Full name is required.')
            ->assertSee('Store name is required.')
            ->assertSee('Email is required.')
            ->assertSee('Phone number is required.')
            ->assertSee('Password is required.')
            ->assertSee('Please confirm your password.');
    }

    public function test_registration_displays_matching_format_and_password_validation_messages(): void
    {
        $this->get(route('vendor.register.view'))
            ->assertOk()
            ->assertSee('data-msg-required="Phone number is required."', false)
            ->assertSee('data-msg-invalid="Enter a 10-digit mobile number."', false)
            ->assertSee('data-msg-minlength="Password must be at least 8 characters."', false)
            ->assertSee('data-msg-match="Passwords do not match."', false);

        $this->from(route('vendor.register.view'))
            ->followingRedirects()
            ->post(route('vendor.register.post'), [
                'name' => 'Taylor Vendor',
                'email' => 'not-an-email',
                'phone' => '123',
                'store_name' => 'Taylor Goods',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertOk()
            ->assertSee('Enter a valid email address.')
            ->assertSee('Enter a 10-digit mobile number.')
            ->assertSee('Password must be at least 8 characters.')
            ->assertSee('Passwords do not match.');
    }
}
