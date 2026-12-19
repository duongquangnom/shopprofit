<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'sku',
        'cost_price',
        'selling_price',
        'stock_quantity',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

