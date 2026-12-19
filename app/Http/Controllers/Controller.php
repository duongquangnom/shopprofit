<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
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

    protected function queryString(Request $request, string $key, string $default = ''): string
    {
        $value = $request->query($key);

        if (!is_string($value)) {
            return $default;
        }

        return trim($value);
    }

    protected function parseStrictDate(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $value);
            if ($parsed && $parsed->format('Y-m-d') === $value) {
                return $parsed->startOfDay();
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    protected function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
