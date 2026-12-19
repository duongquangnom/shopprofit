<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'rent' => 'Thuê mặt bằng',
        'ads' => 'Quảng cáo / Marketing',
        'salary' => 'Lương nhân viên',
        'utilities' => 'Điện / Nước / Internet',
        'packaging' => 'Bao bì / Đóng gói',
        'shipping' => 'Chi phí vận chuyển chung',
        'other' => 'Chi phí khác',
    ];

    protected $fillable = [
        'shop_id',
        'user_id',
        'title',
        'category',
        'amount',
        'expense_date',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
