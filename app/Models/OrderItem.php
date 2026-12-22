<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_name_snapshot',
        'quantity',
        'returned_quantity',
        'unit_cost_price',
        'unit_selling_price',
        'subtotal_amount',
        'subtotal_profit',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'returned_quantity' => 'integer',
        'unit_cost_price' => 'decimal:2',
        'unit_selling_price' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'subtotal_profit' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function returnItems()
    {
        return $this->hasMany(OrderReturnItem::class);
    }

    public function getRemainingQuantityAttribute(): int
    {
        return max(0, (int) $this->quantity - (int) $this->returned_quantity);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->product_name_snapshot ?: ($this->product?->name ?? 'Sản phẩm đã xóa');
    }
}
