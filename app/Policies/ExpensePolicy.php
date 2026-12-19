<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    public function update(User $user, Expense $expense): bool
    {
        return (int) $user->shop_id === (int) $expense->shop_id;
    }

    public function delete(User $user, Expense $expense): bool
    {
        return (int) $user->shop_id === (int) $expense->shop_id
            && $user->role === 'owner';
    }
}
