<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'order_id',
        'user_id',
        'return_code',
        'refund_amount',
        'returned_cost',
        'restock_items',
        'reason',
        'return_date',
    ];

    protected $casts = [
        'refund_amount' => 'decimal:2',
        'returned_cost' => 'decimal:2',
        'restock_items' => 'boolean',
        'return_date' => 'datetime',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderReturnItem::class);
    }

    public static function generateReturnCode(int $shopId, ?CarbonInterface $returnDate = null): string
    {
        $date = $returnDate ?? now();
        $prefix = 'TH-' . $date->format('Ymd') . '-';

        $codes = self::where('shop_id', $shopId)
            ->where('return_code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck('return_code');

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
