<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        $isMySql = in_array($driver, ['mysql', 'mariadb'], true);

        // 1. Products: shop_id NOT NULL, user_id nullable + SET NULL, decimal(15,2), SKU unique chi tinh dong chua xoa mem
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['shop_id']);
            $table->dropForeign(['user_id']);
            $table->dropUnique(['shop_id', 'sku']);
        });

        if ($isMySql) {
            DB::statement('ALTER TABLE products MODIFY shop_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE products MODIFY user_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE products MODIFY cost_price DECIMAL(15,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE products MODIFY selling_price DECIMAL(15,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE products ADD COLUMN active_sku VARCHAR(255) GENERATED ALWAYS AS (IF(deleted_at IS NULL, sku, NULL)) STORED AFTER sku');
        }

        Schema::table('products', function (Blueprint $table) use ($isMySql) {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            if ($isMySql) {
                $table->unique(['shop_id', 'active_sku'], 'products_shop_id_active_sku_unique');
            } else {
                $table->unique(['shop_id', 'sku']);
            }
        });

        // 2. Orders: shop_id NOT NULL, user_id nullable + SET NULL, order_date DATETIME, decimal(15,2)
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['shop_id']);
            $table->dropForeign(['user_id']);
        });

        if ($isMySql) {
            DB::statement('ALTER TABLE orders MODIFY shop_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE orders MODIFY user_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE orders MODIFY order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
            DB::statement('ALTER TABLE orders MODIFY subtotal_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY shipping_fee DECIMAL(15,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY platform_fee DECIMAL(15,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY total_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY total_cost DECIMAL(15,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY total_profit DECIMAL(15,2) NOT NULL DEFAULT 0.00');
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        // 3. Order items: decimal(15,2)
        if ($isMySql) {
            DB::statement('ALTER TABLE order_items MODIFY unit_cost_price DECIMAL(15,2) NOT NULL');
            DB::statement('ALTER TABLE order_items MODIFY unit_selling_price DECIMAL(15,2) NOT NULL');
            DB::statement('ALTER TABLE order_items MODIFY subtotal_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE order_items MODIFY subtotal_profit DECIMAL(15,2) NOT NULL');
        }

        // 4. Expenses: shop_id NOT NULL, user_id nullable + SET NULL, decimal(15,2)
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['shop_id']);
            $table->dropForeign(['user_id']);
        });

        if ($isMySql) {
            DB::statement('ALTER TABLE expenses MODIFY shop_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE expenses MODIFY user_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE expenses MODIFY amount DECIMAL(15,2) NOT NULL');
        }

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        $isMySql = in_array($driver, ['mysql', 'mariadb'], true);

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['shop_id']);
            $table->dropForeign(['user_id']);
        });
        if ($isMySql) {
            DB::statement('ALTER TABLE expenses MODIFY amount DECIMAL(12,2) NOT NULL');
            DB::statement('ALTER TABLE expenses MODIFY shop_id BIGINT UNSIGNED NULL');
        }
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        if ($isMySql) {
            DB::statement('ALTER TABLE order_items MODIFY unit_cost_price DECIMAL(12,2) NOT NULL');
            DB::statement('ALTER TABLE order_items MODIFY unit_selling_price DECIMAL(12,2) NOT NULL');
            DB::statement('ALTER TABLE order_items MODIFY subtotal_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE order_items MODIFY subtotal_profit DECIMAL(12,2) NOT NULL');
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['shop_id']);
            $table->dropForeign(['user_id']);
        });
        if ($isMySql) {
            DB::statement('ALTER TABLE orders MODIFY subtotal_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY shipping_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY platform_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY total_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY total_profit DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE orders MODIFY order_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
            DB::statement('ALTER TABLE orders MODIFY shop_id BIGINT UNSIGNED NULL');
        }
        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('products', function (Blueprint $table) use ($isMySql) {
            if ($isMySql) {
                $table->dropUnique('products_shop_id_active_sku_unique');
            } else {
                $table->dropUnique(['shop_id', 'sku']);
            }
            $table->dropForeign(['shop_id']);
            $table->dropForeign(['user_id']);
        });
        if ($isMySql) {
            DB::statement('ALTER TABLE products DROP COLUMN active_sku');
            DB::statement('ALTER TABLE products MODIFY cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE products MODIFY selling_price DECIMAL(12,2) NOT NULL DEFAULT 0.00');
            DB::statement('ALTER TABLE products MODIFY shop_id BIGINT UNSIGNED NULL');
        }
        Schema::table('products', function (Blueprint $table) {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unique(['shop_id', 'sku']);
        });
    }
};
