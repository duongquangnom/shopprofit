<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OrderProfitTest extends TestCase
{
    use DatabaseTransactions;

    private function createShopWithOwner(string $name = 'Test Shop'): array
    {
        $shop = Shop::create(['name' => $name, 'currency' => 'VND']);
        $user = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'owner',
        ]);

        return [$shop, $user];
    }

    public function test_order_creation_calculates_profit_and_deducts_stock(): void
    {
        [$shop, $user] = $this->createShopWithOwner();

        $p1 = Product::create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
            'name' => 'Áo thun',
            'cost_price' => 100000,
            'selling_price' => 200000,
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
        ]);

        $response = $this->actingAs($user)->post(route('orders.store'), [
            'customer_name' => 'Khách A',
            'channel' => 'shopee',
            'payment_method' => 'transfer',
            'discount_amount' => 20000,
            'platform_fee' => 15000,
            'shipping_fee' => 10000,
            'products' => [
                ['id' => $p1->id, 'quantity' => 2],
            ],
        ]);

        $order = Order::where('shop_id', $shop->id)->firstOrFail();
        $response->assertRedirect(route('orders.show', $order));

        // Subtotal = 400k, Discount = 20k => total_amount = 380k
        // Cost = 200k, Platform = 15k, Shipping = 10k => total_profit = 155k
        $this->assertEquals(400000, (float) $order->subtotal_amount);
        $this->assertEquals(380000, (float) $order->total_amount);
        $this->assertEquals(200000, (float) $order->total_cost);
        $this->assertEquals(155000, (float) $order->total_profit);
        $this->assertEquals(8, $p1->fresh()->stock_quantity);
    }

    public function test_duplicate_product_rows_cannot_oversell_stock_and_rollback(): void
    {
        [$shop, $user] = $this->createShopWithOwner();

        $p1 = Product::create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
            'name' => 'Sản phẩm ít hàng',
            'cost_price' => 50000,
            'selling_price' => 100000,
            'stock_quantity' => 3,
            'low_stock_threshold' => 1,
        ]);

        $response = $this->actingAs($user)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => [
                ['id' => $p1->id, 'quantity' => 2],
                ['id' => $p1->id, 'quantity' => 2], // Tổng = 4 > tồn kho 3
            ],
        ]);

        $response->assertSessionHasErrors('products');
        $this->assertEquals(3, $p1->fresh()->stock_quantity);
        $this->assertEquals(0, Order::where('shop_id', $shop->id)->count());
    }

    public function test_cancel_order_restores_stock(): void
    {
        [$shop, $user] = $this->createShopWithOwner();

        $p1 = Product::create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
            'name' => 'Túi tote',
            'cost_price' => 40000,
            'selling_price' => 100000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 1,
        ]);

        $this->actingAs($user)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => [['id' => $p1->id, 'quantity' => 3]],
        ]);

        $order = Order::where('shop_id', $shop->id)->firstOrFail();
        $this->assertEquals(2, $p1->fresh()->stock_quantity);

        $this->actingAs($user)->patch(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(5, $p1->fresh()->stock_quantity);
    }

    public function test_soft_deleting_product_keeps_order_history(): void
    {
        [$shop, $user] = $this->createShopWithOwner();

        $p1 = Product::create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
            'name' => 'Áo khoác giới hạn',
            'cost_price' => 200000,
            'selling_price' => 350000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 1,
        ]);

        $this->actingAs($user)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => [['id' => $p1->id, 'quantity' => 1]],
        ]);

        $order = Order::where('shop_id', $shop->id)->firstOrFail();

        $this->actingAs($user)->delete(route('products.destroy', $p1));
        $this->assertSoftDeleted('products', ['id' => $p1->id]);

        $this->actingAs($user)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Áo khoác giới hạn');
    }

    public function test_shop_cannot_access_other_shop_order_or_product(): void
    {
        [$shopA, $userA] = $this->createShopWithOwner('Shop A');
        [$shopB, $userB] = $this->createShopWithOwner('Shop B');

        $productA = Product::create([
            'shop_id' => $shopA->id,
            'user_id' => $userA->id,
            'name' => 'SP Shop A',
            'cost_price' => 50000,
            'selling_price' => 100000,
            'stock_quantity' => 10,
            'low_stock_threshold' => 1,
        ]);

        $this->actingAs($userA)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => [['id' => $productA->id, 'quantity' => 1]],
        ]);

        $orderA = Order::where('shop_id', $shopA->id)->firstOrFail();

        $this->actingAs($userB)->get(route('products.edit', $productA))->assertForbidden();
        $this->actingAs($userB)->get(route('orders.show', $orderA))->assertForbidden();
        $this->actingAs($userB)->patch(route('orders.cancel', $orderA))->assertForbidden();
    }

    public function test_dashboard_and_pages_load_successfully(): void
    {
        [$shop, $user] = $this->createShopWithOwner();

        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();

        $this->actingAs($user)->get('/home')->assertOk();
        $this->actingAs($user)->get('/products')->assertOk();
        $this->actingAs($user)->get('/categories')->assertOk();
        $this->actingAs($user)->get('/orders')->assertOk();
        $this->actingAs($user)->get('/expenses')->assertOk();
    }
}
