<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SecurityAndIdorTest extends TestCase
{
    use DatabaseTransactions;

    private function makeShop(string $name): array
    {
        $shop = Shop::create(['name' => $name, 'currency' => 'VND']);
        $owner = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'owner',
        ]);

        return [$shop, $owner];
    }

    public function test_unauthenticated_users_are_redirected_from_all_shop_routes(): void
    {
        $this->get('/home')->assertRedirect('/login');
        $this->get('/categories')->assertRedirect('/login');
        $this->get('/products')->assertRedirect('/login');
        $this->get('/orders')->assertRedirect('/login');
        $this->get('/expenses')->assertRedirect('/login');
    }

    public function test_idor_blocked_across_all_crud_modules_and_foreign_keys(): void
    {
        [$shopA, $ownerA] = $this->makeShop('Shop A');
        [$shopB, $ownerB] = $this->makeShop('Shop B');

        $catA = Category::create(['shop_id' => $shopA->id, 'name' => 'Cat A']);
        $prodA = Product::create([
            'shop_id' => $shopA->id,
            'category_id' => $catA->id,
            'user_id' => $ownerA->id,
            'name' => 'Prod A',
            'cost_price' => 50000,
            'selling_price' => 100000,
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
        ]);
        $expA = Expense::create([
            'shop_id' => $shopA->id,
            'user_id' => $ownerA->id,
            'title' => 'Exp A',
            'category' => 'ads',
            'amount' => 100000,
            'expense_date' => now()->toDateString(),
        ]);

        $this->actingAs($ownerA)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => [['id' => $prodA->id, 'quantity' => 1]],
        ]);
        $orderA = Order::where('shop_id', $shopA->id)->firstOrFail();

        // Categories IDOR
        $this->actingAs($ownerB)->get(route('categories.edit', $catA))->assertForbidden();
        $this->actingAs($ownerB)->put(route('categories.update', $catA), ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($ownerB)->delete(route('categories.destroy', $catA))->assertForbidden();

        // Products IDOR
        $this->actingAs($ownerB)->get(route('products.edit', $prodA))->assertForbidden();
        $this->actingAs($ownerB)->put(route('products.update', $prodA), [
            'name' => 'Hacked',
            'cost_price' => 1,
            'selling_price' => 2,
            'stock_quantity' => 1,
            'low_stock_threshold' => 1,
        ])->assertForbidden();
        $this->actingAs($ownerB)->delete(route('products.destroy', $prodA))->assertForbidden();

        // Cross-tenant FK injection: Shop B cannot attach Shop A's category_id to Shop B's product
        $this->actingAs($ownerB)->post(route('products.store'), [
            'name' => 'Prod B',
            'category_id' => $catA->id,
            'cost_price' => 10000,
            'selling_price' => 20000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 1,
        ])->assertSessionHasErrors('category_id');

        // Orders IDOR + cross-tenant product_id injection
        $this->actingAs($ownerB)->get(route('orders.show', $orderA))->assertForbidden();
        $this->actingAs($ownerB)->patch(route('orders.cancel', $orderA))->assertForbidden();
        $this->actingAs($ownerB)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => [['id' => $prodA->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('products.0.id');

        // Expenses IDOR
        $this->actingAs($ownerB)->get(route('expenses.edit', $expA))->assertForbidden();
        $this->actingAs($ownerB)->put(route('expenses.update', $expA), [
            'title' => 'Hacked',
            'category' => 'other',
            'amount' => 1,
            'expense_date' => now()->toDateString(),
        ])->assertForbidden();
        $this->actingAs($ownerB)->delete(route('expenses.destroy', $expA))->assertForbidden();

        // Shop A data remains completely intact
        $this->assertEquals('Cat A', $catA->fresh()->name);
        $this->assertEquals('Prod A', $prodA->fresh()->name);
        $this->assertEquals('Exp A', $expA->fresh()->title);
        $this->assertEquals('completed', $orderA->fresh()->status);
    }

    public function test_xss_payloads_are_escaped_in_views(): void
    {
        [$shop, $owner] = $this->makeShop('XSS Shop');
        $payload = '<script>alert("xss")</script>';

        Product::create([
            'shop_id' => $shop->id,
            'user_id' => $owner->id,
            'name' => $payload,
            'cost_price' => 10000,
            'selling_price' => 20000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 1,
        ]);

        Expense::create([
            'shop_id' => $shop->id,
            'user_id' => $owner->id,
            'title' => $payload,
            'category' => 'other',
            'amount' => 5000,
            'expense_date' => now()->toDateString(),
        ]);

        $this->actingAs($owner)->get(route('products.index'))
            ->assertOk()
            ->assertDontSee($payload, false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);

        $this->actingAs($owner)->get(route('expenses.index'))
            ->assertOk()
            ->assertDontSee($payload, false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_sqli_array_injection_and_calendar_overflow_are_handled_safely(): void
    {
        [$shop, $owner] = $this->makeShop('Injection Shop');

        Product::create([
            'shop_id' => $shop->id,
            'user_id' => $owner->id,
            'name' => 'Áo thun thường',
            'cost_price' => 50000,
            'selling_price' => 100000,
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
        ]);

        // SQLi & wildcard escaping: "%" should not match normal product
        $this->actingAs($owner)->get('/products?search=' . urlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertDontSee('Áo thun thường');

        $this->actingAs($owner)->get('/products?search=%25')
            ->assertOk()
            ->assertDontSee('Áo thun thường');

        // Query-string array injection must not throw HTTP 500
        $this->actingAs($owner)->get('/products?search[]=x&category_id[]=1')->assertOk();
        $this->actingAs($owner)->get('/orders?search[]=x&status[]=completed&channel[]=pos&date_from=2026-02-31')->assertOk();
        $this->actingAs($owner)->get('/expenses?search[]=x&category[]=ads&month[]=2026-12')->assertOk();
        $this->actingAs($owner)->get('/home?range[]=custom&date_from=2026-02-31&date_to=2026-13-40')->assertOk();

        // POST array injection on products.*.id
        $this->actingAs($owner)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => [['id' => [1], 'quantity' => 1]],
        ])->assertSessionHasErrors('products.0.id');
    }

    public function test_order_rejects_excessive_item_count(): void
    {
        [$shop, $owner] = $this->makeShop('Limit Shop');
        $items = array_fill(0, 101, ['id' => 1, 'quantity' => 1]);

        $this->actingAs($owner)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => $items,
        ])->assertSessionHasErrors('products');
    }

    public function test_security_headers_are_set_on_web_responses(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
