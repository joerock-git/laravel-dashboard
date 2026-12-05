<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
| กติกา: ทุก route ที่ต้อง login อยู่ใน group ที่มี middleware('module:<key>')
| <key> ตรงกับ ModuleRegistry · ชื่อ route ขึ้นต้นด้วย <key>. · suffix อยู่ใน CheckModulePermission::SUFFIX_MAP
*/

Route::redirect('/', '/home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    Route::prefix('notification')->name('notification.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
        Route::post('/{notification}/read', [NotificationController::class, 'read'])->name('read');
    });

    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'show'])->name('show');
        Route::put('/theme', [ProfileController::class, 'updateTheme'])->name('theme');
    });

    Route::middleware('module:dashboard')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    });

    Route::middleware('module:purchase_order')->prefix('purchase-order')->name('purchase_order.')
        ->controller(PurchaseOrderController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            Route::post('/', 'store')->name('store');
            Route::put('/{order}', 'update')->name('update');
            Route::delete('/{order}', 'destroy')->name('destroy');
            Route::post('/{order}/approve', 'approve')->name('approve');
        });

    Route::middleware('module:user')->prefix('user')->name('user.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');      // user.view

        // บทบาทและตารางสิทธิ์ — ติ๊กสิทธิ์จากหน้าจอได้โดยไม่ต้องแก้โปรแกรม
        Route::prefix('role')->name('role.')->controller(RoleController::class)->group(function () {
            Route::get('/', 'index')->name('index');              // user.view
            Route::post('/', 'store')->name('store');             // user.create
            Route::put('/{role}', 'update')->name('update');      // user.update
            Route::delete('/{role}', 'destroy')->name('destroy'); // user.delete
        });

        // บัญชีผู้ใช้ + มอบหมายบทบาท — ประกาศหลัง group role และจำกัด {user} เป็นตัวเลข ไม่ให้ชนกับ /role
        Route::post('/', [UserController::class, 'store'])->name('store');                              // user.create
        Route::put('/{user}', [UserController::class, 'update'])->name('update')->whereNumber('user');    // user.update
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy')->whereNumber('user'); // user.delete
    });
});
