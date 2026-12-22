<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bổ sung cột hoàn tiền, giá vốn hoàn nhập, doanh thu thuần vào orders (an toàn, không xóa dữ liệu cũ)
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('refund_amount', 15, 2)->default(0)->after('discount_amount');
            $table->decimal('net_revenue', 15, 2)->default(0)->after('total_amount');
            $table->decimal('returned_cost', 15, 2)->default(0)->after('total_cost');
        });

        // Backfill doanh thu thuần cho toàn bộ đơn hàng hiện có (refund_amount = 0)
        DB::statement('UPDATE orders SET net_revenue = GREATEST(0, subtotal_amount - discount_amount - refund_amount)');

        // 2. Theo dõi số lượng đã hoàn trên từng dòng sản phẩm của đơn hàng
        Schema::table('order_items', function (Blueprint $table) {
            $table->integer('returned_quantity')->default(0)->after('quantity');
        });

        // 3. Phiếu hoàn hàng / hoàn tiền (hỗ trợ hoàn 1 phần hoặc nhiều lần)
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('return_code', 50);
            $table->decimal('refund_amount', 15, 2)->default(0);
            $table->decimal('returned_cost', 15, 2)->default(0);
            $table->boolean('restock_items')->default(true);
            $table->string('reason', 255)->nullable();
            $table->dateTime('return_date');
            $table->timestamps();

            $table->unique(['shop_id', 'return_code']);
            $table->index(['shop_id', 'return_date']);
        });

        Schema::create('order_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity');
            $table->decimal('unit_refund_amount', 15, 2);
            $table->decimal('unit_cost_price', 15, 2);
            $table->decimal('subtotal_refund', 15, 2);
            $table->decimal('subtotal_cost', 15, 2);
            $table->timestamps();
        });

        // 4. Lịch sử thay đổi giá vốn sản phẩm
        Schema::create('product_cost_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('old_cost_price', 15, 2)->nullable();
            $table->decimal('new_cost_price', 15, 2);
            $table->string('note', 255)->nullable();
            $table->dateTime('effective_at');
            $table->timestamps();

            $table->index(['product_id', 'effective_at']);
        });

        // Seed mốc lịch sử giá vốn ban đầu cho các sản phẩm hiện có (an toàn, chỉ thêm mới)
        $now = now()->toDateTimeString();
        $existingProducts = DB::table('products')->select('id', 'shop_id', 'user_id', 'cost_price', 'created_at')->get();
        foreach ($existingProducts as $product) {
            DB::table('product_cost_histories')->insert([
                'shop_id' => $product->shop_id,
                'product_id' => $product->id,
                'user_id' => $product->user_id,
                'old_cost_price' => null,
                'new_cost_price' => $product->cost_price,
                'note' => 'Giá vốn khởi tạo ban đầu',
                'effective_at' => $product->created_at ?: $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_cost_histories');
        Schema::dropIfExists('order_return_items');
        Schema::dropIfExists('order_returns');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('returned_quantity');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['refund_amount', 'net_revenue', 'returned_cost']);
        });
    }
};
