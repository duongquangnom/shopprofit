<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    public const CHANNELS = [
        'pos' => 'Bán tại quầy (POS)',
        'facebook' => 'Facebook',
        'shopee' => 'Shopee',
        'tiktok' => 'TikTok Shop',
        'other' => 'Kênh khác',
    ];

    public const PAYMENT_METHODS = [
        'cash' => 'Tiền mặt',
        'transfer' => 'Chuyển khoản',
        'cod' => 'Thu hộ (COD)',
    ];

    public const STATUSES = [
        'completed' => 'Hoàn tất',
        'pending' => 'Đang xử lý',
        'cancelled' => 'Đã hủy',
    ];

    protected $fillable = [
        'shop_id',
        'user_id',
        'order_code',
        'customer_name',
        'customer_phone',
        'channel',
        'payment_method',
        'subtotal_amount',
        'discount_amount',
        'shipping_fee',
        'platform_fee',
        'total_amount',
        'total_cost',
        'total_profit',
        'status',
        'note',
        'order_date',
    ];

    protected $casts = [
        'subtotal_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'shipping_fee' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'total_profit' => 'decimal:2',
        'order_date' => 'datetime',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getChannelLabelAttribute(): string
    {
        return self::CHANNELS[$this->channel] ?? $this->channel;
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public static function generateOrderCode(int $shopId): string
    {
        $prefix = 'DH-' . now()->format('Ymd') . '-';
        $lastOrder = self::where('shop_id', $shopId)
            ->where('order_code', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($lastOrder && $lastOrder->order_code) {
            $suffix = (int) substr($lastOrder->order_code, strlen($prefix));
            $nextNumber = $suffix + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
