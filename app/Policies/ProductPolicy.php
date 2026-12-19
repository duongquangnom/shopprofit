<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function update(User $user, Product $product): bool
    {
        return (int) $user->shop_id === (int) $product->shop_id;
    }

    public function delete(User $user, Product $product): bool
    {
        return (int) $user->shop_id === (int) $product->shop_id
            && $user->role === 'owner';
    }
}
