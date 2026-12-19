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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('customer_name')->nullable();
            $table->decimal('total_amount', 12, 2)->default(0); // Tổng tiền khách trả
            $table->decimal('total_profit', 12, 2)->default(0); // Tổng lợi nhuận đơn hàng
            $table->string('status')->default('completed');     // Trạng thái: completed, cancelled
            $table->timestamp('order_date')->useCurrent();      // Ngày bán hàng
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

