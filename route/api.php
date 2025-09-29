<?php

use think\facade\Route;

// 用户认证
Route::group('auth', function () {
    Route::post('register', 'Auth/register');
    Route::post('login', 'Auth/login');
    Route::post('logout', 'Auth/logout');
    Route::get('profile', 'Auth/profile');
    Route::put('profile', 'Auth/updateProfile');
    Route::put('password', 'Auth/changePassword');
    Route::post('verify', 'Auth/verifyIdentity');
})->prefix('api/');

// 用户中心
Route::group('user', function () {
    Route::get('dashboard', 'User/dashboard');
    Route::get('balance', 'User/balance');
    Route::get('earnings', 'User/earnings');
    Route::get('commissions', 'User/commissions');
    Route::get('team', 'User/team');
    Route::post('withdraw', 'User/withdraw');
    Route::get('withdrawals', 'User/withdrawals');
})->prefix('api/');

// 算力管理
Route::group('computing', function () {
    Route::get('products', 'Computing/products');
    Route::get('products/:id', 'Computing/productDetail');
    Route::post('purchase', 'Computing/purchase');
    Route::get('orders', 'Computing/orders');
    Route::get('orders/:id', 'Computing/orderDetail');
    Route::get('my-computing', 'Computing/myComputing');
})->prefix('api/');

// 公共接口
Route::group('common', function () {
    Route::get('config', 'Common/getConfig');
    Route::post('upload', 'Common/upload');
    Route::get('statistics', 'Common/getStatistics');
})->prefix('api/');