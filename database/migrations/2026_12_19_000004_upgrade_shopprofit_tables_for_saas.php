<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->after('shop_id')->constrained()->nullOnDelete();
            $table->integer('low_stock_threshold')->default(5)->after('stock_quantity');
            $table->softDeletes();

            $table->unique(['shop_id', 'sku']);
            $table->index(['shop_id', 'name']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('order_code', 50)->nullable()->after('user_id');
            $table->string('customer_phone', 30)->nullable()->after('customer_name');
            $table->string('channel', 30)->default('pos')->after('customer_phone'); // pos | facebook | shopee | tiktok | other
            $table->string('payment_method', 30)->default('cash')->after('channel'); // cash | transfer | cod
            $table->decimal('subtotal_amount', 12, 2)->default(0)->after('payment_method');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('subtotal_amount');
            $table->decimal('shipping_fee', 12, 2)->default(0)->after('discount_amount');
            $table->decimal('platform_fee', 12, 2)->default(0)->after('shipping_fee');
            $table->decimal('total_cost', 12, 2)->default(0)->after('total_amount');
            $table->text('note')->nullable()->after('status');

            $table->unique(['shop_id', 'order_code']);
            $table->index(['shop_id', 'order_date']);
            $table->index(['shop_id', 'status']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('product_name_snapshot')->nullable()->after('product_id');
            $table->decimal('subtotal_amount', 12, 2)->default(0)->after('unit_selling_price');
            $table->dropForeign(['product_id']);
        });

        // Cho phep product_id = NULL khi san pham bi xoa vinh vien de khong mat lich su don hang
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE order_items MODIFY product_id BIGINT UNSIGNED NULL');
        }

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable()->after('category');

            $table->index(['shop_id', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['shop_id', 'expense_date']);
            $table->dropConstrainedForeignId('shop_id');
            $table->dropColumn('title');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropColumn(['product_name_snapshot', 'subtotal_amount']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE order_items MODIFY product_id BIGINT UNSIGNED NOT NULL');
        }

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['shop_id', 'order_code']);
            $table->dropIndex(['shop_id', 'order_date']);
            $table->dropIndex(['shop_id', 'status']);
            $table->dropConstrainedForeignId('shop_id');
            $table->dropColumn([
                'order_code',
                'customer_phone',
                'channel',
                'payment_method',
                'subtotal_amount',
                'discount_amount',
                'shipping_fee',
                'platform_fee',
                'total_cost',
                'note',
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['shop_id', 'sku']);
            $table->dropIndex(['shop_id', 'name']);
            $table->dropConstrainedForeignId('category_id');
            $table->dropConstrainedForeignId('shop_id');
            $table->dropColumn('low_stock_threshold');
            $table->dropSoftDeletes();
        });
    }
};
