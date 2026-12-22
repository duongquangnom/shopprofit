<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return (int) $user->shop_id === (int) $order->shop_id;
    }

    public function complete(User $user, Order $order): bool
    {
        return (int) $user->shop_id === (int) $order->shop_id;
    }

    public function returnItems(User $user, Order $order): bool
    {
        return (int) $user->shop_id === (int) $order->shop_id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return (int) $user->shop_id === (int) $order->shop_id;
    }
}
