<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity');                    // Số lượng bán
            $table->decimal('unit_cost_price', 12, 2);      // Giá vốn tại thời điểm bán
            $table->decimal('unit_selling_price', 12, 2);   // Giá bán tại thời điểm bán
            $table->decimal('subtotal_profit', 12, 2);      // Lợi nhuận gộp của dòng này (quantity * (selling - cost))
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};

