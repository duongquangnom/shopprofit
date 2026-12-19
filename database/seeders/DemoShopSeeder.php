<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoShopSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('email', 'demo@shopprofit.vn')->exists()) {
            return;
        }

        $shop = Shop::create([
            'name' => 'Shop Thời Trang Minh Anh (Demo)',
            'phone' => '0901234567',
            'address' => '123 Nguyễn Trãi, TP.HCM',
            'currency' => 'VND',
        ]);

        $owner = User::create([
            'shop_id' => $shop->id,
            'name' => 'Minh Anh',
            'email' => 'demo@shopprofit.vn',
            'password' => Hash::make('password123'),
            'role' => 'owner',
        ]);

        $catAo = Category::create(['shop_id' => $shop->id, 'name' => 'Áo thun']);
        $catQuan = Category::create(['shop_id' => $shop->id, 'name' => 'Quần']);
        $catPhuKien = Category::create(['shop_id' => $shop->id, 'name' => 'Phụ kiện']);

        $products = [
            Product::create([
                'shop_id' => $shop->id,
                'category_id' => $catAo->id,
                'user_id' => $owner->id,
                'name' => 'Áo thun cotton basic Trắng',
                'sku' => 'AT-TRANG-M',
                'cost_price' => 85000,
                'selling_price' => 179000,
                'stock_quantity' => 42,
                'low_stock_threshold' => 10,
            ]),
            Product::create([
                'shop_id' => $shop->id,
                'category_id' => $catAo->id,
                'user_id' => $owner->id,
                'name' => 'Áo polo nam cao cấp Đen',
                'sku' => 'PL-DEN-L',
                'cost_price' => 145000,
                'selling_price' => 289000,
                'stock_quantity' => 25,
                'low_stock_threshold' => 8,
            ]),
            Product::create([
                'shop_id' => $shop->id,
                'category_id' => $catQuan->id,
                'user_id' => $owner->id,
                'name' => 'Quần jean ống suông Xanh',
                'sku' => 'QJ-XANH-29',
                'cost_price' => 210000,
                'selling_price' => 395000,
                'stock_quantity' => 4, // Sắp hết hàng
                'low_stock_threshold' => 5,
            ]),
            Product::create([
                'shop_id' => $shop->id,
                'category_id' => $catPhuKien->id,
                'user_id' => $owner->id,
                'name' => 'Túi tote canvas Minimal',
                'sku' => 'TT-CANVAS',
                'cost_price' => 45000,
                'selling_price' => 119000,
                'stock_quantity' => 3, // Sắp hết hàng
                'low_stock_threshold' => 5,
            ]),
        ];

        $sampleOrders = [
            ['days_ago' => 7, 'customer' => 'Nguyễn Lan', 'channel' => 'shopee', 'payment' => 'transfer', 'discount' => 15000, 'shipping' => 10000, 'platform' => 18000, 'items' => [[0, 2], [3, 1]]],
            ['days_ago' => 5, 'customer' => 'Trần Minh', 'channel' => 'facebook', 'payment' => 'cod', 'discount' => 0, 'shipping' => 20000, 'platform' => 0, 'items' => [[1, 1], [2, 1]]],
            ['days_ago' => 3, 'customer' => 'Lê Thảo', 'channel' => 'pos', 'payment' => 'cash', 'discount' => 20000, 'shipping' => 0, 'platform' => 0, 'items' => [[0, 3]]],
            ['days_ago' => 1, 'customer' => 'Phạm Hùng', 'channel' => 'tiktok', 'payment' => 'transfer', 'discount' => 10000, 'shipping' => 0, 'platform' => 22000, 'items' => [[1, 2], [3, 2]]],
            ['days_ago' => 0, 'customer' => null, 'channel' => 'pos', 'payment' => 'transfer', 'discount' => 0, 'shipping' => 0, 'platform' => 0, 'items' => [[2, 1], [0, 1]]],
        ];

        foreach ($sampleOrders as $idx => $spec) {
            $orderDate = now()->subDays($spec['days_ago'])->setTime(10 + $idx, 15);
            $subtotal = 0;
            $cost = 0;
            $lines = [];

            foreach ($spec['items'] as [$pIdx, $qty]) {
                $p = $products[$pIdx];
                $lineAmount = (float) $p->selling_price * $qty;
                $lineCost = (float) $p->cost_price * $qty;
                $subtotal += $lineAmount;
                $cost += $lineCost;

                $lines[] = [
                    'product_id' => $p->id,
                    'product_name_snapshot' => $p->name,
                    'quantity' => $qty,
                    'unit_cost_price' => $p->cost_price,
                    'unit_selling_price' => $p->selling_price,
                    'subtotal_amount' => $lineAmount,
                    'subtotal_profit' => $lineAmount - $lineCost,
                ];
            }

            $totalAmount = max(0, $subtotal - $spec['discount']);
            $totalProfit = $totalAmount - $cost - $spec['platform'] - $spec['shipping'];

            $order = Order::create([
                'shop_id' => $shop->id,
                'user_id' => $owner->id,
                'order_code' => 'DH-' . $orderDate->format('Ymd') . '-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT),
                'customer_name' => $spec['customer'],
                'channel' => $spec['channel'],
                'payment_method' => $spec['payment'],
                'subtotal_amount' => $subtotal,
                'discount_amount' => $spec['discount'],
                'shipping_fee' => $spec['shipping'],
                'platform_fee' => $spec['platform'],
                'total_amount' => $totalAmount,
                'total_cost' => $cost,
                'total_profit' => $totalProfit,
                'status' => 'completed',
                'order_date' => $orderDate,
            ]);

            foreach ($lines as $line) {
                $order->items()->create($line);
            }
        }

        $expenses = [
            ['title' => 'Quảng cáo Facebook tuần 2', 'category' => 'ads', 'amount' => 350000, 'days_ago' => 6],
            ['title' => 'Hộp carton & túi đóng hàng', 'category' => 'packaging', 'amount' => 180000, 'days_ago' => 4],
            ['title' => 'Tiền internet cửa hàng', 'category' => 'utilities', 'amount' => 220000, 'days_ago' => 1],
        ];

        foreach ($expenses as $exp) {
            Expense::create([
                'shop_id' => $shop->id,
                'user_id' => $owner->id,
                'title' => $exp['title'],
                'category' => $exp['category'],
                'amount' => $exp['amount'],
                'expense_date' => now()->subDays($exp['days_ago'])->toDateString(),
            ]);
        }
    }
}
