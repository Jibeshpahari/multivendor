<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ClearApplicationCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_clear_application_cache(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Artisan::shouldReceive('call')
            ->once()
            ->with('optimize:clear')
            ->andReturn(0);

        $this->actingAs($admin)
            ->from(route('admin.settings.site-settings'))
            ->get(route('admin.settings.clear-cache'))
            ->assertRedirect(route('admin.settings.site-settings'))
            ->assertSessionHas('success', 'Application cache cleared successfully.');
    }

    public function test_cache_clear_failure_is_reported(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Artisan::shouldReceive('call')
            ->once()
            ->with('optimize:clear')
            ->andReturn(1);
        Artisan::shouldReceive('output')
            ->once()
            ->andReturn('Command failed.');

        $this->actingAs($admin)
            ->from(route('admin.settings.site-settings'))
            ->get(route('admin.settings.clear-cache'))
            ->assertRedirect(route('admin.settings.site-settings'))
            ->assertSessionHas('error', 'Unable to clear the application cache.');
    }

    public function test_non_admin_cannot_clear_application_cache(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.settings.clear-cache'))
            ->assertForbidden();
    }
}
