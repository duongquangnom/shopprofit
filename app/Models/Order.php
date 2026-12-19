<?php

namespace App\Models;

use Carbon\CarbonInterface;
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

    public static function generateOrderCode(int $shopId, ?CarbonInterface $orderDate = null): string
    {
        $date = $orderDate ?? now();
        $prefix = 'DH-' . $date->format('Ymd') . '-';

        // Khóa các đơn cùng shop + cùng ngày để tránh trùng mã khi nhiều request chạy song song
        $codes = self::where('shop_id', $shopId)
            ->where('order_code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck('order_code');

        $maxSuffix = 0;
        $prefixLen = strlen($prefix);
        foreach ($codes as $code) {
            $suffix = (int) substr((string) $code, $prefixLen);
            if ($suffix > $maxSuffix) {
                $maxSuffix = $suffix;
            }
        }

        return $prefix . str_pad((string) ($maxSuffix + 1), 3, '0', STR_PAD_LEFT);
    }
}
