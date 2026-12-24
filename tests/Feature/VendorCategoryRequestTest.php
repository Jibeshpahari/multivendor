<?php

namespace Tests\Feature;

use App\Models\Admin\SiteSetting;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorCategoryRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_can_submit_a_category_request_with_an_approved_parent(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $parent = Category::create([
            'name' => 'Home',
            'slug' => 'home',
            'status' => 'approved',
            'is_active' => true,
        ]);

        $this->actingAs($vendor)
            ->post(route('vendor.categories.store'), [
                'name' => 'Outdoor Lighting',
                'parent_id' => $parent->id,
                'request_reason' => 'Customers need lights for patios.',
                'example_products' => 'Wall lantern, solar path lights',
            ])
            ->assertRedirect(route('vendor.categories.index', ['tab' => 'requests']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'vendor_id' => $vendor->id,
            'name' => 'Outdoor Lighting',
            'slug' => 'outdoor-lighting',
            'parent_id' => $parent->id,
            'status' => 'pending',
            'is_active' => false,
            'request_reason' => 'Customers need lights for patios.',
            'example_products' => 'Wall lantern, solar path lights',
        ]);
    }

    public function test_vendor_cannot_select_an_unapproved_parent_category(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $pendingParent = Category::create([
            'vendor_id' => $vendor->id,
            'name' => 'Pending Parent',
            'slug' => 'pending-parent',
            'status' => 'pending',
            'is_active' => false,
        ]);

        $this->actingAs($vendor)
            ->from(route('vendor.categories.index', ['tab' => 'requests']))
            ->post(route('vendor.categories.store'), [
                'name' => 'Child Request',
                'parent_id' => $pendingParent->id,
            ])
            ->assertRedirect(route('vendor.categories.index', ['tab' => 'requests']))
            ->assertSessionHasErrors('parent_id');

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_vendor_request_names_are_checked_case_insensitively_in_real_time_and_on_submit(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        Category::create([
            'name' => 'Garden Tools',
            'slug' => 'garden-tools',
            'status' => 'approved',
            'is_active' => true,
        ]);

        $this->actingAs($vendor)
            ->getJson(route('vendor.categories.check-name', ['name' => 'garden tools']))
            ->assertOk()
            ->assertJsonPath('available', false);

        $this->from(route('vendor.categories.index', ['tab' => 'requests']))
            ->post(route('vendor.categories.store'), ['name' => 'GARDEN TOOLS'])
            ->assertRedirect(route('vendor.categories.index', ['tab' => 'requests']))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_vendor_can_only_edit_or_delete_its_own_pending_requests(): void
    {
        $owner = User::factory()->create(['role' => 'vendor']);
        $otherVendor = User::factory()->create(['role' => 'vendor']);
        $request = Category::create([
            'vendor_id' => $owner->id,
            'name' => 'Garden Storage',
            'slug' => 'garden-storage',
            'status' => 'pending',
            'is_active' => false,
        ]);

        $this->actingAs($otherVendor)
            ->put(route('vendor.categories.update', $request), ['name' => 'Changed Name'])
            ->assertNotFound();

        $this->actingAs($otherVendor)
            ->delete(route('vendor.categories.destroy', $request))
            ->assertNotFound();

        $this->actingAs($owner)
            ->put(route('vendor.categories.update', $request), [
                'name' => 'Garden Storage Plus',
                'status' => 'approved',
            ])
            ->assertRedirect(route('vendor.categories.index', ['tab' => 'requests']));

        $this->assertDatabaseHas('categories', [
            'id' => $request->id,
            'vendor_id' => $owner->id,
            'name' => 'Garden Storage Plus',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->delete(route('vendor.categories.destroy', $request->fresh()))
            ->assertRedirect(route('vendor.categories.index', ['tab' => 'requests']));

        $this->assertDatabaseMissing('categories', ['id' => $request->id]);
    }

    public function test_vendor_can_edit_and_resubmit_a_rejected_request(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $request = Category::create([
            'vendor_id' => $vendor->id,
            'name' => 'Handmade Decor',
            'slug' => 'handmade-decor',
            'status' => 'rejected',
            'is_active' => false,
            'rejection_reason' => 'Use the existing Home Decor category.',
        ]);

        $this->actingAs($vendor)
            ->put(route('vendor.categories.update', $request), [
                'name' => 'Handmade Wall Decor',
                'request_reason' => 'We have unique artisan wall products.',
                'example_products' => 'Woven wall hanging',
            ])
            ->assertRedirect(route('vendor.categories.index', ['tab' => 'requests']))
            ->assertSessionHas('success', 'Your category request was resubmitted for review.');

        $this->assertDatabaseHas('categories', [
            'id' => $request->id,
            'name' => 'Handmade Wall Decor',
            'status' => 'pending',
            'is_active' => false,
            'rejection_reason' => null,
            'request_reason' => 'We have unique artisan wall products.',
            'example_products' => 'Woven wall hanging',
        ]);
    }

    public function test_admin_approval_makes_a_requested_category_available_to_all_vendors(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $admin = User::factory()->create(['role' => 'admin']);
        SiteSetting::set('site_title', 'Example Site');
        $category = Category::create([
            'vendor_id' => $vendor->id,
            'name' => 'Pet Carriers',
            'slug' => 'pet-carriers',
            'status' => 'pending',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.categories.approve', $category))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'status' => 'approved',
            'is_active' => true,
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.categories.index'))
            ->assertOk()
            ->assertSee('Pet Carriers');
    }

    public function test_admin_can_reject_a_request_with_feedback_visible_to_its_vendor(): void
    {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $admin = User::factory()->create(['role' => 'admin']);
        SiteSetting::set('site_title', 'Example Site');
        $category = Category::create([
            'vendor_id' => $vendor->id,
            'name' => 'Luxury Pet Supplies',
            'slug' => 'luxury-pet-supplies',
            'status' => 'pending',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.categories.reject', $category), [
                'rejection_reason' => 'Please use the existing Pet Supplies category.',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'status' => 'rejected',
            'rejection_reason' => 'Please use the existing Pet Supplies category.',
            'is_active' => false,
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.categories.index', ['tab' => 'requests']))
            ->assertOk()
            ->assertSee('Rejected')
            ->assertSee('Admin feedback:')
            ->assertSee('Please use the existing Pet Supplies category.');
    }

    public function test_admin_product_form_only_lists_approved_active_categories(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        SiteSetting::set('site_title', 'Example Site');
        Category::create([
            'name' => 'Approved Tableware',
            'slug' => 'approved-tableware',
            'status' => 'approved',
            'is_active' => true,
        ]);
        Category::create([
            'vendor_id' => User::factory()->create(['role' => 'vendor'])->id,
            'name' => 'Pending Tableware',
            'slug' => 'pending-tableware',
            'status' => 'pending',
            'is_active' => false,
        ]);
        Category::create([
            'name' => 'Inactive Tableware',
            'slug' => 'inactive-tableware',
            'status' => 'approved',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.add'))
            ->assertOk()
            ->assertSee('Approved Tableware')
            ->assertDontSee('Pending Tableware')
            ->assertDontSee('Inactive Tableware');
    }

    public function test_product_request_rejects_an_unapproved_category_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $category = Category::create([
            'vendor_id' => $vendor->id,
            'name' => 'Pending Tableware',
            'slug' => 'pending-tableware',
            'status' => 'pending',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.products.add'))
            ->post(route('admin.products.save'), [
                'name' => 'New Tableware',
                'price' => '10.00',
                'stock' => '1',
                'category_id' => $category->id,
                'vendor_id' => $vendor->id,
                'ship_type' => 'physical',
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.products.add'))
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_vendor_routes_require_a_vendor_account(): void
    {
        SiteSetting::set('site_title', 'Example Site');
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('vendor.categories.index'))
            ->assertForbidden();
    }
}
