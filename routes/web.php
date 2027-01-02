<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\WaiterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect(auth()->user()->homeRoute()) : redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Customer (scanned from the table QR code)  →  /t/05
|--------------------------------------------------------------------------
*/
Route::prefix('t/{table}')->name('customer.')->controller(CustomerController::class)->group(function () {
    Route::get('/', 'scan')->name('scan');          // QR code lands here → straight to the menu
    Route::get('/home', 'welcome')->name('welcome'); // services: waiter, WiFi, bill, reviews
    Route::get('/menu', 'menu')->name('menu');
    Route::post('/guest', 'saveGuest')->name('guest')->middleware('throttle:30,1');
    Route::post('/order', 'placeOrder')->name('order.store')->middleware('throttle:20,1');
    Route::get('/orders', 'orders')->name('orders');
    Route::get('/orders/live', 'ordersLive')->name('orders.live');
    Route::get('/orders/{order}', 'orderStatus')->name('order.show');
    Route::get('/orders/{order}/live', 'orderLive')->name('order.live');
    Route::get('/bill', 'bill')->name('bill');
    Route::get('/bill/pdf', 'billPdf')->name('bill.pdf');
    Route::get('/receipt/{payment}', 'receipt')->name('receipt');
    Route::post('/bill/request', 'requestBill')->name('bill.request')->middleware('throttle:10,1');
    Route::post('/coupon', 'applyCoupon')->name('coupon.apply')->middleware('throttle:10,1');
    Route::delete('/coupon', 'removeCoupon')->name('coupon.remove');
    Route::post('/waiter', 'requestWaiter')->name('waiter')->middleware('throttle:10,1');
    Route::get('/review', 'review')->name('review');
    Route::post('/review', 'storeReview')->name('review.store')->middleware('throttle:5,1');
});

// Razorpay online payment
Route::post('t/{table}/pay/razorpay', [PaymentController::class, 'create'])->name('customer.pay.create')->middleware('throttle:10,1');
Route::post('t/{table}/pay/razorpay/verify', [PaymentController::class, 'verify'])->name('customer.pay.verify')->middleware('throttle:20,1');
Route::post('razorpay/webhook', [PaymentController::class, 'webhook'])->name('razorpay.webhook');

/*
|--------------------------------------------------------------------------
| Staff login
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/customer-login/send-otp', [CustomerAuthController::class, 'sendOtp'])->name('customer.otp.send')->middleware('throttle:15,1');
    Route::post('/customer-login/verify-otp', [CustomerAuthController::class, 'verifyOtp'])->name('customer.otp.verify')->middleware('throttle:15,1');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::post('/customer-logout', [CustomerAuthController::class, 'logout'])->name('customer.logout')->middleware('auth:customer');

/*
|--------------------------------------------------------------------------
| Logged-in Customer Portal (Mobile OTP)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:customer')->prefix('customer')->name('customer.portal.')->controller(CustomerPortalController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/slots', 'slots')->name('slots');
    Route::get('/slots/availability', 'availability')->name('slots.availability');
    Route::post('/slots', 'bookSlot')->name('slots.store');
    Route::post('/slots/{slot}/cancel', 'cancelSlot')->name('slots.cancel');
    Route::get('/history', 'history')->name('history');
    Route::get('/reviews', 'reviews')->name('reviews');
    Route::post('/reviews', 'storeReview')->name('reviews.store');
    Route::get('/profile', 'profile')->name('profile');
    Route::put('/profile', 'updateProfile')->name('profile.update');
});

/*
|--------------------------------------------------------------------------
| Kitchen Display (KDS)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:kitchen'])->prefix('kitchen')->name('kitchen.')->group(function () {
    Route::get('/', [KitchenController::class, 'index'])->name('index');
    Route::get('/feed', [KitchenController::class, 'feed'])->name('feed');
    Route::post('/orders/{order}/status', [KitchenController::class, 'updateStatus'])->name('status');
});

/*
|--------------------------------------------------------------------------
| Waiter screen
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:waiter'])->prefix('waiter')->name('waiter.')->group(function () {
    Route::get('/', [WaiterController::class, 'index'])->name('index');
    Route::get('/feed', [WaiterController::class, 'feed'])->name('feed');
    Route::post('/requests/{serviceRequest}/done', [WaiterController::class, 'completeRequest'])->name('request.done');
    Route::post('/orders/{order}/served', [WaiterController::class, 'serve'])->name('serve');
    Route::post('/tables/{table}/paid', [WaiterController::class, 'markPaid'])->name('paid');
    Route::post('/tables/{table}/transfer', [WaiterController::class, 'transfer'])->name('transfer');
});

/*
|--------------------------------------------------------------------------
| Owner Dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:owner'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications');

    Route::resource('categories', Admin\CategoryController::class)->except(['show', 'create', 'edit']);

    Route::get('menu/download-pdf', [Admin\MenuItemController::class, 'downloadMenuPdf'])->name('menu.pdf');
    Route::resource('menu', Admin\MenuItemController::class)->parameters(['menu' => 'menuItem'])->except('show');
    Route::post('menu/{menuItem}/toggle', [Admin\MenuItemController::class, 'toggle'])->name('menu.toggle');

    Route::resource('tables', Admin\TableController::class)->except(['create', 'edit']);
    Route::post('tables/{table}/seats', [Admin\TableController::class, 'updateSeats'])->name('tables.seats');
    Route::post('tables/{table}/transfer', [Admin\TableController::class, 'transfer'])->name('tables.transfer');
    Route::get('tables/{table}/qr.svg', [Admin\TableController::class, 'qr'])->name('tables.qr');
    Route::get('qr-print', [Admin\TableController::class, 'printAll'])->name('tables.print');

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/export/pdf', [Admin\OrderController::class, 'exportPdf'])->name('orders.pdf');
    Route::get('orders/feed', [Admin\OrderController::class, 'feed'])->name('orders.feed');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('orders/{order}/paid', [Admin\OrderController::class, 'markPaid'])->name('orders.paid');

    Route::resource('staff', Admin\StaffController::class)->parameters(['staff' => 'user'])->except(['show', 'create', 'edit']);

    Route::get('attendance', [Admin\AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('attendance', [Admin\AttendanceController::class, 'store'])->name('attendance.store');
    Route::post('attendance/holiday', [Admin\AttendanceController::class, 'toggleHoliday'])->name('attendance.holiday');
    Route::get('attendance/{user}', [Admin\AttendanceController::class, 'show'])->name('attendance.show');
    Route::post('attendance/{user}/salary', [Admin\AttendanceController::class, 'updateSalary'])->name('attendance.salary');
    Route::get('attendance/{user}/export/pdf', [Admin\AttendanceController::class, 'exportPdf'])->name('attendance.pdf');
    Route::get('attendance/{user}/export/excel', [Admin\AttendanceController::class, 'exportExcel'])->name('attendance.excel');

    Route::resource('coupons', Admin\CouponController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('expenses', Admin\ExpenseController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('sales', [Admin\SalesController::class, 'index'])->name('sales');
    Route::get('sales/export/pdf', [Admin\SalesController::class, 'exportPdf'])->name('sales.pdf');
    Route::get('sales/export/excel', [Admin\SalesController::class, 'exportExcel'])->name('sales.excel');
    Route::post('sales/send-report', [Admin\SalesController::class, 'sendReport'])->name('sales.send');

    Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments');

    Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers');

    Route::get('slots', [Admin\SlotController::class, 'index'])->name('slots.index');
    Route::post('slots/settings', [Admin\SlotController::class, 'saveSettings'])->name('slots.settings');
    Route::post('slots/overrides', [Admin\SlotController::class, 'saveOverride'])->name('slots.overrides.store');
    Route::delete('slots/overrides/{override}', [Admin\SlotController::class, 'deleteOverride'])->name('slots.overrides.destroy');
    Route::post('slots/{slot}/status', [Admin\SlotController::class, 'updateStatus'])->name('slots.status');

    Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews');

    Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings');
    Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
});

// Serve uploaded media directly from storage/app/public (works even without public/storage symlink)
Route::get('media/{path}', function (string $path) {
    $full = storage_path('app/public/' . ltrim($path, '/'));
    abort_unless(is_file($full), 404);

    return response()->file($full);
})->where('path', '.*')->name('media');

Route::get('storage/{path}', function (string $path) {
    $full = storage_path('app/public/' . ltrim($path, '/'));
    abort_unless(is_file($full), 404);

    return response()->file($full);
})->where('path', '.*');
