<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('online-menu');
})->name('home');

Route::get('/order/status', function () {
    return view('order-status', ['invoice' => null]);
})->name('order.track');

Route::get('/order/{id}/status', function (string $id) {
    return view('order-status', ['invoice' => $id]);
})->name('order.status');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('admin/onboarding', 'admin.onboarding')->name('admin.onboarding');
});

Route::middleware(['auth', 'verified', 'onboarding'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::view('admin/menu', 'admin.menu')->name('admin.menu');
    Route::view('admin/categories', 'admin.categories')->name('admin.categories');
    Route::view('admin/cashier', 'admin.cashier')->name('admin.cashier');
    Route::view('admin/orders', 'admin.orders')->name('admin.orders');
    Route::view('admin/history', 'admin.history')->name('admin.history');
    Route::view('admin/reports', 'admin.reports')->name('admin.reports');
});

require __DIR__.'/settings.php';
