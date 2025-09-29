<?php

use think\facade\Route;

// 管理员登录认证
Route::group('auth', function () {
    Route::post('login', 'Auth/login');
    Route::post('logout', 'Auth/logout');
    Route::get('profile', 'Auth/profile');
    Route::put('profile', 'Auth/updateProfile');
    Route::put('password', 'Auth/changePassword');
})->prefix('admin/');

// 仪表盘
Route::group('dashboard', function () {
    Route::get('index', 'Dashboard/index');
    Route::get('statistics', 'Dashboard/statistics');
    Route::get('user-growth', 'Dashboard/userGrowth');
    Route::get('order-trends', 'Dashboard/orderTrends');
    Route::get('product-stats', 'Dashboard/productStats');
})->prefix('admin/');

// 用户管理
Route::group('users', function () {
    Route::get('index', 'User/index');
    Route::get(':id', 'User/detail');
    Route::put(':id/status', 'User/updateStatus');
    Route::get(':id/orders', 'User/orders');
    Route::get(':id/earnings', 'User/earnings');
    Route::get(':id/team', 'User/team');
    Route::post('export', 'User/export');
})->prefix('admin/');

// 算力产品管理
Route::group('products', function () {
    Route::get('index', 'Product/index');
    Route::post('create', 'Product/create');
    Route::get(':id', 'Product/detail');
    Route::put(':id', 'Product/update');
    Route::delete(':id', 'Product/delete');
    Route::put(':id/status', 'Product/updateStatus');
})->prefix('admin/');

// 订单管理
Route::group('orders', function () {
    Route::get('index', 'Order/index');
    Route::get(':id', 'Order/detail');
    Route::put(':id/status', 'Order/updateStatus');
    Route::get('statistics', 'Order/statistics');
    Route::post('export', 'Order/export');
})->prefix('admin/');

// 收益管理
Route::group('earnings', function () {
    Route::get('daily', 'Earning/daily');
    Route::get('referral', 'Earning/referral');
    Route::post('distribute', 'Earning/distribute');
    Route::get('statistics', 'Earning/statistics');
    Route::post('manual-generate', 'Earning/manualGenerate');
})->prefix('admin/');

// 提现管理
Route::group('withdrawals', function () {
    Route::get('index', 'Withdrawal/index');
    Route::get(':id', 'Withdrawal/detail');
    Route::put(':id/approve', 'Withdrawal/approve');
    Route::put(':id/reject', 'Withdrawal/reject');
    Route::put(':id/complete', 'Withdrawal/complete');
    Route::get('statistics', 'Withdrawal/statistics');
})->prefix('admin/');

// 系统管理
Route::group('system', function () {
    Route::get('config', 'System/getConfig');
    Route::put('config', 'System/updateConfig');
    Route::get('logs', 'System/getLogs');
    Route::post('backup', 'System/backup');
    Route::post('cache/clear', 'System/clearCache');
})->prefix('admin/');

// 管理员管理
Route::group('admins', function () {
    Route::get('index', 'Admin/index');
    Route::post('create', 'Admin/create');
    Route::get(':id', 'Admin/detail');
    Route::put(':id', 'Admin/update');
    Route::delete(':id', 'Admin/delete');
    Route::put(':id/status', 'Admin/updateStatus');
    Route::put(':id/password', 'Admin/resetPassword');
})->prefix('admin/');