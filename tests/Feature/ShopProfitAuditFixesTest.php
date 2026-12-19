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

class ShopProfitAuditFixesTest extends TestCase
{
    use DatabaseTransactions;

    private function makeShop(string $name = 'Audit Shop'): array
    {
        $shop = Shop::create(['name' => $name, 'currency' => 'VND']);
        $owner = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'owner',
        ]);

        return [$shop, $owner];
    }

    public function test_can_reuse_sku_after_soft_deleting_previous_product(): void
    {
        [$shop, $owner] = $this->makeShop();

        $this->actingAs($owner)->post(route('products.store'), [
            'name' => 'Áo cũ',
            'sku' => 'SKU-REUSE-01',
            'cost_price' => 50000,
            'selling_price' => 100000,
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
        ])->assertRedirect(route('products.index'));

        $oldProduct = Product::where('shop_id', $shop->id)->where('sku', 'SKU-REUSE-01')->firstOrFail();
        $this->actingAs($owner)->delete(route('products.destroy', $oldProduct))
            ->assertRedirect(route('products.index'));

        $this->actingAs($owner)->post(route('products.store'), [
            'name' => 'Áo mới cùng SKU',
            'sku' => 'SKU-REUSE-01',
            'cost_price' => 60000,
            'selling_price' => 120000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 1,
        ])->assertRedirect(route('products.index'));

        $this->assertEquals(1, Product::where('shop_id', $shop->id)->where('sku', 'SKU-REUSE-01')->count());
        $this->assertEquals(2, Product::withTrashed()->where('shop_id', $shop->id)->where('sku', 'SKU-REUSE-01')->count());
    }

    public function test_order_code_uses_order_date_and_increments_by_max_suffix(): void
    {
        [$shop, $owner] = $this->makeShop();

        $product = Product::create([
            'shop_id' => $shop->id,
            'user_id' => $owner->id,
            'name' => 'SP ngày cũ',
            'cost_price' => 50000,
            'selling_price' => 100000,
            'stock_quantity' => 20,
            'low_stock_threshold' => 2,
        ]);

        $this->actingAs($owner)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'order_date' => '2026-12-01T09:00',
            'products' => [['id' => $product->id, 'quantity' => 1]],
        ]);

        $this->actingAs($owner)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'order_date' => '2026-12-01T15:30',
            'products' => [['id' => $product->id, 'quantity' => 1]],
        ]);

        $codes = Order::where('shop_id', $shop->id)->orderBy('id')->pluck('order_code')->all();
        $this->assertSame(['DH-20261201-001', 'DH-20261201-002'], $codes);
    }

    public function test_discount_cannot_exceed_subtotal_amount(): void
    {
        [$shop, $owner] = $this->makeShop();

        $product = Product::create([
            'shop_id' => $shop->id,
            'user_id' => $owner->id,
            'name' => 'Mũ lưỡi trai',
            'cost_price' => 30000,
            'selling_price' => 80000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 1,
        ]);

        $this->actingAs($owner)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'discount_amount' => 100000,
            'products' => [['id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('discount_amount');

        $this->assertEquals(5, $product->fresh()->stock_quantity);
    }

    public function test_deleting_staff_user_preserves_shop_orders_products_and_expenses(): void
    {
        [$shop, $owner] = $this->makeShop();
        $staff = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'staff',
        ]);

        $product = Product::create([
            'shop_id' => $shop->id,
            'user_id' => $staff->id,
            'name' => 'SP nhân viên tạo',
            'cost_price' => 40000,
            'selling_price' => 90000,
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
        ]);

        $expense = Expense::create([
            'shop_id' => $shop->id,
            'user_id' => $staff->id,
            'title' => 'Mua băng dính',
            'category' => 'packaging',
            'amount' => 50000,
            'expense_date' => now()->toDateString(),
        ]);

        $this->actingAs($staff)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => [['id' => $product->id, 'quantity' => 1]],
        ]);

        $order = Order::where('shop_id', $shop->id)->firstOrFail();

        // Xóa tài khoản nhân viên
        $staff->delete();

        $this->assertNotNull($product->fresh());
        $this->assertNull($product->fresh()->user_id);
        $this->assertNotNull($order->fresh());
        $this->assertNull($order->fresh()->user_id);
        $this->assertNotNull($expense->fresh());
        $this->assertNull($expense->fresh()->user_id);
    }

    public function test_staff_cannot_delete_product_category_or_expense(): void
    {
        [$shop, $owner] = $this->makeShop();
        $staff = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'staff',
        ]);

        $category = Category::create(['shop_id' => $shop->id, 'name' => 'Danh mục test']);
        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'user_id' => $owner->id,
            'name' => 'SP test role',
            'cost_price' => 10000,
            'selling_price' => 20000,
            'stock_quantity' => 5,
            'low_stock_threshold' => 1,
        ]);
        $expense = Expense::create([
            'shop_id' => $shop->id,
            'user_id' => $owner->id,
            'title' => 'Thuê mặt bằng',
            'category' => 'rent',
            'amount' => 1000000,
            'expense_date' => now()->toDateString(),
        ]);

        $this->actingAs($staff)->delete(route('products.destroy', $product))->assertForbidden();
        $this->actingAs($staff)->delete(route('categories.destroy', $category))->assertForbidden();
        $this->actingAs($staff)->delete(route('expenses.destroy', $expense))->assertForbidden();
    }

    public function test_invalid_date_query_params_and_overflow_amounts_are_handled_safely(): void
    {
        [$shop, $owner] = $this->makeShop();

        $this->actingAs($owner)->get('/home?range=custom&date_from=not-a-date&date_to=99999')->assertOk();
        $this->actingAs($owner)->get('/orders?date_from=invalid&date_to=invalid')->assertOk();
        $this->actingAs($owner)->get('/expenses?month=not-a-month')->assertOk();

        $this->actingAs($owner)->post(route('products.store'), [
            'name' => 'SP giá quá lớn',
            'cost_price' => 99999999999999,
            'selling_price' => 100000,
            'stock_quantity' => 1,
            'low_stock_threshold' => 1,
        ])->assertSessionHasErrors('cost_price');

        $this->actingAs($owner)->post(route('expenses.store'), [
            'title' => 'Chi phí quá lớn',
            'category' => 'other',
            'amount' => 99999999999999,
            'expense_date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');
    }

    public function test_register_creates_shop_and_user_without_shop_is_forbidden(): void
    {
        $email = 'newowner_' . uniqid() . '@shopprofit.vn';
        $this->post('/register', [
            'shop_name' => 'Tiệm Cà Phê Test',
            'name' => 'Chủ Tiệm',
            'email' => $email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/home');

        $user = User::where('email', $email)->firstOrFail();
        $this->assertNotNull($user->shop_id);
        $this->assertEquals('owner', $user->role);

        $orphan = User::factory()->create(['shop_id' => null]);
        $this->actingAs($orphan)->get('/home')->assertForbidden();
    }

    public function test_dashboard_net_profit_excludes_cancelled_orders(): void
    {
        [$shop, $owner] = $this->makeShop();

        $product = Product::create([
            'shop_id' => $shop->id,
            'user_id' => $owner->id,
            'name' => 'Sản phẩm dashboard',
            'cost_price' => 100000,
            'selling_price' => 250000,
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
        ]);

        // Đơn hoàn tất: DT 250k, vốn 100k, lãi 150k
        $this->actingAs($owner)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => [['id' => $product->id, 'quantity' => 1]],
        ]);

        // Đơn bị hủy: không được tính vào doanh thu / lãi
        $this->actingAs($owner)->post(route('orders.store'), [
            'channel' => 'pos',
            'payment_method' => 'cash',
            'products' => [['id' => $product->id, 'quantity' => 2]],
        ]);
        $cancelledOrder = Order::where('shop_id', $shop->id)->orderByDesc('id')->firstOrFail();
        $this->actingAs($owner)->patch(route('orders.cancel', $cancelledOrder));

        // Chi phí: 50k => Lợi nhuận ròng = 150k - 50k = 100k
        Expense::create([
            'shop_id' => $shop->id,
            'user_id' => $owner->id,
            'title' => 'Đóng gói',
            'category' => 'packaging',
            'amount' => 50000,
            'expense_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($owner)->get('/home?range=this_month');
        $response->assertOk()
            ->assertViewHas('revenue', 250000.0)
            ->assertViewHas('grossProfit', 150000.0)
            ->assertViewHas('totalExpenses', 50000.0)
            ->assertViewHas('netProfit', 100000.0)
            ->assertViewHas('orderCount', 1);
    }
}
