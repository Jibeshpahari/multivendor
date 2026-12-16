<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_store_items_and_payment_attempts_with_product_snapshots(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'name' => 'Desk Lamp',
            'slug' => 'desk-lamp',
            'sku' => 'LAMP-001',
            'status' => 'active',
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'MV-20261209-001',
            'currency' => 'INR',
            'subtotal' => 49.95,
            'grand_total' => 49.95,
            'shipping_name' => 'Customer Name',
            'shipping_address_line_1' => '1 Market Street',
        ]);

        $item = $order->items()->create([
            'vendor_id' => $vendor->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 49.95,
            'total' => 49.95,
        ]);
        $payment = $order->payments()->create([
            'provider' => 'stripe',
            'payment_method' => 'card',
            'amount' => 49.95,
            'currency' => 'INR',
            'provider_payment_id' => 'pi_test_001',
        ]);

        $this->assertSame($customer->id, $order->user->id);
        $this->assertSame($item->id, $order->items->sole()->id);
        $this->assertSame($payment->id, $order->payments->sole()->id);

        $product->delete();

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'product_id' => null,
            'product_name' => 'Desk Lamp',
            'sku' => 'LAMP-001',
            'total' => '49.95',
        ]);
    }

    public function test_admin_can_create_list_and_edit_an_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'name' => 'Desk Lamp',
            'slug' => 'admin-order-desk-lamp',
            'sku' => 'ADMIN-LAMP-001',
            'price' => '49.95',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Add Order');
        $this->get(route('admin.orders.add'))->assertOk()->assertSee('Order details');

        $this->post(route('admin.orders.save'), [
            'user_id' => $customer->id,
            'status' => 'pending',
            'payment_status' => 'pending',
            'currency' => 'inr',
            'discount_total' => '5.00',
            'tax_total' => '5.00',
            'shipping_total' => '10.00',
            'shipping_name' => 'Customer Name',
            'shipping_address_line_1' => '1 Market Street',
            'shipping_country' => 'in',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'unit_price' => '49.95',
            ]],
        ])->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $item = $order->items()->sole();
        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{6}$/', $order->order_number);
        $this->assertSame('INR', $order->currency);
        $this->assertSame('109.90', $order->grand_total);
        $this->assertSame('in', strtolower($order->shipping_country));
        $this->assertSame('49.95', $item->unit_price);
        $this->assertSame('99.90', $item->total);

        $this->get(route('admin.orders.edit', $order))
            ->assertOk()
            ->assertSee($order->order_number);
        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->order_number);

        $this->post(route('admin.orders.save', $order), [
            'user_id' => $customer->id,
            'status' => 'confirmed',
            'payment_status' => 'authorized',
            'currency' => 'INR',
            'discount_total' => '0.00',
            'tax_total' => '0.00',
            'shipping_total' => '0.00',
            'items' => [[
                'id' => $item->id,
                'product_id' => $product->id,
                'quantity' => 3,
                'unit_price' => '49.95',
            ]],
        ])->assertRedirect(route('admin.orders.edit', $order));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'confirmed',
            'grand_total' => '149.85',
        ]);
        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'quantity' => 3,
            'total' => '149.85',
        ]);
        $this->assertDatabaseCount('order_items', 1);

        $product->delete();
        $this->get(route('admin.orders.edit', $order))
            ->assertOk()
            ->assertSee('Deleted product: Desk Lamp');
        $this->post(route('admin.orders.save', $order), [
            'status' => 'confirmed',
            'payment_status' => 'authorized',
            'currency' => 'INR',
            'discount_total' => '0.00',
            'tax_total' => '0.00',
            'shipping_total' => '0.00',
            'items' => [[
                'id' => $item->id,
                'product_id' => '',
                'quantity' => 3,
                'unit_price' => '49.95',
            ]],
        ])->assertRedirect(route('admin.orders.edit', $order));
        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'product_id' => null,
            'product_name' => 'Desk Lamp',
            'total' => '149.85',
        ]);
    }

    public function test_order_discount_cannot_exceed_items_subtotal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vendor = User::factory()->create(['role' => 'vendor']);
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'name' => 'Desk Lamp',
            'slug' => 'discount-test-lamp',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->from(route('admin.orders.add'))
            ->post(route('admin.orders.save'), [
                'status' => 'pending',
                'payment_status' => 'pending',
                'currency' => 'INR',
                'discount_total' => '10.01',
                'tax_total' => '0.00',
                'shipping_total' => '0.00',
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'unit_price' => '10.00',
                ]],
            ])
            ->assertSessionHasErrors('discount_total');

        $this->assertDatabaseCount('orders', 0);
    }
}
