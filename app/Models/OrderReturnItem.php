<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderReturnItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_return_id',
        'order_item_id',
        'quantity',
        'unit_refund_amount',
        'unit_cost_price',
        'subtotal_refund',
        'subtotal_cost',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_refund_amount' => 'decimal:2',
        'unit_cost_price' => 'decimal:2',
        'subtotal_refund' => 'decimal:2',
        'subtotal_cost' => 'decimal:2',
    ];

    public function orderReturn()
    {
        return $this->belongsTo(OrderReturn::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }
}
