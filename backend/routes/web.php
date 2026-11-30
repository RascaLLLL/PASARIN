<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::prefix('pasarin')->group(function (): void {
    Route::get('/state', [AccountController::class, 'index']);
    Route::middleware('throttle:8,1')->group(function (): void {
        Route::post('/login', [AccountController::class, 'login']);
        Route::post('/register', [AccountController::class, 'register']);
        Route::post('/recovery', [AccountController::class, 'recovery']);
        Route::post('/reset-password', [AccountController::class, 'resetPassword']);
    });
    Route::post('/logout', [AccountController::class, 'logout']);
    Route::post('/chat', [CommunityController::class, 'chat'])->middleware('throttle:20,1');

    Route::middleware('auth')->group(function (): void {
        Route::put('/account', [AccountController::class, 'update']);
        Route::post('/identity', [OwnerController::class, 'identity']);
        Route::post('/stores', [OwnerController::class, 'store']);
        Route::put('/stores/{store}', [OwnerController::class, 'store']);
        Route::post('/products', [OwnerController::class, 'product']);
        Route::put('/products/{product}', [OwnerController::class, 'product']);
        Route::delete('/products/{product}', [OwnerController::class, 'deleteProduct']);
        Route::post('/reviews', [CommunityController::class, 'review']);
        Route::post('/reports', [CommunityController::class, 'report']);

        Route::prefix('admin')->group(function (): void {
            Route::post('/categories', [AdminController::class, 'category']);
            Route::put('/categories/{category}', [AdminController::class, 'category']);
            Route::delete('/categories/{category}', [AdminController::class, 'deleteCategory']);
            Route::put('/verifications/{user}', [AdminController::class, 'verify']);
            Route::put('/owners/{user}', [AdminController::class, 'block']);
            Route::put('/reports/{report}', [AdminController::class, 'moderate']);
            Route::put('/content/{type}/{id}', [AdminController::class, 'toggle'])->whereIn('type', ['store', 'product']);
        });
    });
});

Route::get('/assets/{asset}', [MediaController::class, 'asset'])->where('asset', '[A-Za-z0-9_./-]+');
Route::get('/media/store/{store}/{slot}', [MediaController::class, 'store'])->whereIn('slot', ['logo', 'banner'])->name('media.store');
Route::get('/media/product/{product}/{image}', [MediaController::class, 'product'])->whereNumber('image')->name('media.product');
Route::get('/media/identity/{user}/{kind}', [MediaController::class, 'identity'])->whereIn('kind', ['ktp', 'nib'])->name('media.identity');

Route::get('/', PageController::class);
Route::get('/{path}', PageController::class)->where('path', '(?:(?:admin|umkm)/)?[a-z-]+\.html');
Route::fallback(fn (\Illuminate\Http\Request $request) => app(PageController::class)($request, '404.html'));
