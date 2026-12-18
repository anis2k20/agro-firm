<?php

use App\Http\Controllers\Api\V1\AuthController as PortalAuthController;
use App\Http\Controllers\Api\V1\MeController as PortalMeController;
use App\Http\Controllers\Api\V1\PaymentController as PortalPaymentController;
use App\Http\Controllers\Api\V1\PurchaseController as PortalPurchaseController;
use App\Http\Controllers\Api\V1\StockController as PortalStockController;
use App\Http\Controllers\Api\V1\VoucherController as PortalVoucherController;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    $user = $request->user();

    return ApiResponse::success([
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
    ]);
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function (): void {
    Route::post('/login', [PortalAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('api.v1.login');

    Route::middleware(['auth:sanctum', 'portal', 'throttle:60,1'])->group(function (): void {
        Route::post('/logout', [PortalAuthController::class, 'logout'])->name('api.v1.logout');
        Route::get('/me', [PortalMeController::class, 'show'])->name('api.v1.me');
        Route::get('/purchases', [PortalPurchaseController::class, 'index'])->name('api.v1.purchases.index');
        Route::get('/purchases/{id}', [PortalPurchaseController::class, 'show'])
            ->whereNumber('id')
            ->name('api.v1.purchases.show');
        Route::get('/purchases/{id}/receipt', [PortalPurchaseController::class, 'receipt'])
            ->whereNumber('id')
            ->name('api.v1.purchases.receipt');
        Route::get('/payments', [PortalPaymentController::class, 'index'])->name('api.v1.payments.index');
        Route::get('/vouchers', [PortalVoucherController::class, 'index'])->name('api.v1.vouchers.index');
        Route::get('/stock', [PortalStockController::class, 'index'])->name('api.v1.stock.index');
    });
});
