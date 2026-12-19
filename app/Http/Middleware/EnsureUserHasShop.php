<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasShop
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->shop_id) {
            abort(403, 'Tài khoản của bạn chưa được gắn với cửa hàng nào.');
        }

        return $next($request);
    }
}
