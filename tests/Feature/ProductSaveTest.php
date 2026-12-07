<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSaveTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_product_from_the_product_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $category = Category::create([
            'name' => 'Home',
            'slug' => 'home',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.products.add'))->assertOk();

        $data = [
            'name' => 'Desk Lamp',
            'description' => 'A simple desk lamp.',
            'brand' => 'North',
            'notes' => '<p>Fragile.</p>',
            'price' => '49.95',
            'compare_at_price' => '59.95',
            'charge_tax' => '1',
            'stock' => '12',
            'continue_selling' => '1',
            'sku' => 'LAMP-001',
            'category_id' => $category->id,
            'vendor_id' => $vendor->id,
            'ship_type' => 'physical',
            'weight' => '1.25',
            'weight_unit' => 'kg',
            'length' => '20',
            'width' => '15',
            'height' => '10',
            'dimension_unit' => 'cm',
            'status' => 'draft',
        ];

        $response = $this->actingAs($admin)->post(route('admin.products.save'), $data);

        $product = Product::query()->sole();

        $response->assertRedirect(route('admin.products.edit', $product))
            ->assertSessionHas('success');
        $this->actingAs($admin)->get(route('admin.products.edit', $product))->assertOk();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Desk Lamp',
            'slug' => 'desk-lamp',
            'price' => '49.95',
            'compare_at_price' => '59.95',
            'notes' => '<p>Fragile.</p>',
            'sku' => 'LAMP-001',
            'status' => 'draft',
        ]);

        $data['name'] = 'Desk Lamp Plus';
        $data['status'] = 'active';
        $this->actingAs($admin)->post(route('admin.products.save', $product), $data)
            ->assertRedirect(route('admin.products.edit', $product));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Desk Lamp Plus',
            'slug' => 'desk-lamp-plus',
            'sku' => 'LAMP-001',
            'status' => 'active',
        ]);
    }

    public function test_product_is_not_created_with_a_non_vendor_owner(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($admin)->from(route('admin.products.add'))->followingRedirects()
            ->post(route('admin.products.save'), [
                'name' => 'Invalid product',
                'price' => '10.00',
                'vendor_id' => $user->id,
                'ship_type' => 'physical',
                'status' => 'draft',
            ]);

        $response->assertOk()
            ->assertSee('The selected vendor id is invalid.')
            ->assertDontSee('Product could not be saved. Please correct these errors:');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_id_created_by_media_upload_is_updated_instead_of_creating_another_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $placeholder = Product::create([
            'vendor_id' => $admin->id,
            'name' => 'Untitled product',
            'slug' => 'media-upload-placeholder',
            'status' => 'draft',
        ]);
        $media = $placeholder->productMedia()->create([
            'path' => 'products/media-upload-placeholder/image.webp',
            'type' => 'image/webp',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.products.save'), [
            'product_id' => $placeholder->id,
            'name' => 'Product with an image',
            'price' => '15.00',
            'stock' => '3',
            'vendor_id' => $vendor->id,
            'ship_type' => 'physical',
            'status' => 'draft',
        ]);

        $response->assertRedirect(route('admin.products.edit', $placeholder));
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseHas('products', [
            'id' => $placeholder->id,
            'name' => 'Product with an image',
            'vendor_id' => $vendor->id,
            'slug' => 'product-with-an-image',
        ]);
        $this->assertDatabaseHas('product_media', [
            'id' => $media->id,
            'product_id' => $placeholder->id,
        ]);
    }
}
