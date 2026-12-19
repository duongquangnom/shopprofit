<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function update(User $user, Category $category): bool
    {
        return (int) $user->shop_id === (int) $category->shop_id;
    }

    public function delete(User $user, Category $category): bool
    {
        return (int) $user->shop_id === (int) $category->shop_id
            && $user->role === 'owner';
    }
}
