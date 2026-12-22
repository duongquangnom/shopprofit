<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('home');
    }

    return view('welcome');
});

Auth::routes();

Route::middleware(['auth', 'has.shop'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Danh mục sản phẩm
    Route::resource('categories', CategoryController::class)->except(['show']);

    // Sản phẩm
    Route::resource('products', ProductController::class)->except(['show']);

    // Đơn hàng
    Route::resource('orders', OrderController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('/orders/{order}/complete', [OrderController::class, 'complete'])->name('orders.complete');
    Route::post('/orders/{order}/returns', [OrderController::class, 'returnItems'])->name('orders.returns.store');
    Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    // Chi phí vận hành
    Route::resource('expenses', ExpenseController::class)->except(['show']);
});
