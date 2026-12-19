<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    protected function currentShopId(): int
    {
        $user = Auth::user();
        abort_if(!$user || !$user->shop_id, 403, 'Tài khoản chưa được gắn với cửa hàng nào.');

        return (int) $user->shop_id;
    }
}
