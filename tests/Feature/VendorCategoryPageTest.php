<?php

namespace Tests\Feature;

use App\Models\Admin\SiteSetting;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorCategoryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_can_open_the_categories_empty_state(): void
    {
        SiteSetting::set('site_title', 'Example Site');
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)
            ->get(route('vendor.categories.index'))
            ->assertOk()
            ->assertSee('Categories')
            ->assertSee('No approved categories found')
            ->assertSee('Product Categories')
            ->assertSee('My Requests')
            ->assertSee('Marketplace')
            ->assertSee('Source')
            ->assertSee('Your products')
            ->assertDontSee('sub-dot')
            ->assertSee('Search categories')
            ->assertSee('Request category')
            ->assertSee('vendor-category-modal')
            ->assertSee('data-bs-toggle="modal"', false)
            ->assertSee('Why do you need it?')
            ->assertSee('Example products')
            ->assertSee('Send request')
            ->assertDontSee('offcanvas')
            ->assertSee(route('vendor.categories.index'));
    }

    public function test_vendor_can_browse_category_hierarchy_and_product_counts(): void
    {
        SiteSetting::set('site_title', 'Example Site');
        $vendor = User::factory()->create(['role' => 'vendor']);
        $parent = Category::create([
            'name' => 'Home',
            'slug' => 'home',
            'is_active' => true,
        ]);
        $child = Category::create([
            'name' => 'Lighting',
            'slug' => 'lighting',
            'parent_id' => $parent->id,
            'is_active' => true,
        ]);
        Product::create([
            'vendor_id' => $vendor->id,
            'name' => 'Desk Lamp',
            'slug' => 'desk-lamp',
            'category_id' => $child->id,
            'status' => 'active',
        ]);
        Product::create([
            'vendor_id' => User::factory()->create(['role' => 'vendor'])->id,
            'name' => 'Second Desk Lamp',
            'slug' => 'second-desk-lamp',
            'category_id' => $child->id,
            'status' => 'active',
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.categories.index', ['tab' => 'approved', 'date_sort' => 'name_asc']))
            ->assertOk()
            ->assertSee('Home')
            ->assertSee('Lighting')
            ->assertSee('Added by admin')
            ->assertSeeInOrder(['Lighting', 'Added by admin', '1', 'Add product']);
    }

    public function test_request_view_status_filter_shows_only_matching_requests(): void
    {
        SiteSetting::set('site_title', 'Example Site');
        $vendor = User::factory()->create(['role' => 'vendor']);
        Category::create([
            'vendor_id' => $vendor->id,
            'name' => 'Pending Request',
            'slug' => 'pending-request',
            'status' => 'pending',
            'is_active' => false,
        ]);
        Category::create([
            'vendor_id' => $vendor->id,
            'name' => 'Rejected Request',
            'slug' => 'rejected-request',
            'status' => 'rejected',
            'is_active' => false,
            'rejection_reason' => 'Use another category.',
        ]);

        $this->actingAs($vendor)
            ->get(route('vendor.categories.index', ['tab' => 'requests', 'status' => 'rejected', 'search' => 'Rejected']))
            ->assertOk()
            ->assertSee('1 pending')
            ->assertSee('1 rejected')
            ->assertSee('Rejected Request')
            ->assertDontSee('Pending Request')
            ->assertSee('Requested on')
            ->assertSee('Admin: Use another category.')
            ->assertSee('Search categories')
            ->assertSee(route('vendor.categories.index', ['tab' => 'requests']));
    }

    public function test_vendor_can_open_the_products_empty_state(): void
    {
        SiteSetting::set('site_title', 'Example Site');
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->actingAs($vendor)
            ->get(route('vendor.products.index'))
            ->assertOk()
            ->assertSee('No products yet')
            ->assertSee(route('vendor.products.index'));
    }
}
