<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// سيرفر التراخيص والسحابة (سيرفر المالك فقط، HQ_ENABLED=true) — مشفر وبتوكن
Route::prefix('hq')->middleware('hq')->group(function () {
    Route::post('/request', [\App\Http\Controllers\HqApiController::class, 'request'])->middleware('throttle:20,1');
    Route::post('/status', [\App\Http\Controllers\HqApiController::class, 'status'])->middleware('throttle:30,1');
    Route::post('/heartbeat', [\App\Http\Controllers\HqApiController::class, 'heartbeat'])->middleware('throttle:30,1');
});
Route::get('/releases/latest', [\App\Http\Controllers\SiteController::class, 'latest'])->middleware(['hq', 'throttle:60,1']);
Route::post('/cloud/sync', [\App\Http\Controllers\CloudSyncController::class, 'sync'])->middleware(['hq', 'cloud.token']);
Route::post('/cloud/lock', [\App\Http\Controllers\CloudSyncController::class, 'lock'])->middleware(['hq', 'cloud.token']);
Route::middleware(['hq', 'cloud.token', 'throttle:120,1'])->prefix('/cloud/web')->group(function () {
    Route::get('/shop', [\App\Http\Controllers\CloudSyncController::class, 'webShopData']);
    Route::post('/shop', [\App\Http\Controllers\CloudSyncController::class, 'webShopSave']);
    Route::post('/order', [\App\Http\Controllers\CloudSyncController::class, 'webOrder']);
    Route::get('/receipt/{id}', [\App\Http\Controllers\CloudSyncController::class, 'webReceipt'])->whereNumber('id');
    Route::get('/cats', [\App\Http\Controllers\Cloud\BranchStoreController::class, 'cats']);
    Route::get('/cat-items', [\App\Http\Controllers\Cloud\BranchStoreController::class, 'catItems']);
    Route::get('/cat-map', [\App\Http\Controllers\Cloud\BranchStoreController::class, 'catMap']);
    Route::post('/item-fix', [\App\Http\Controllers\Cloud\BranchStoreController::class, 'itemFix']);
    Route::post('/cat-rename', [\App\Http\Controllers\Cloud\BranchStoreController::class, 'catRename']);
    Route::post('/cat-image', [\App\Http\Controllers\Cloud\BranchStoreController::class, 'catImage']);
    Route::post('/upload', [\App\Http\Controllers\Cloud\BranchStoreController::class, 'upload']);
    Route::get('/products', [\App\Http\Controllers\Cloud\BranchProductsController::class, 'items']);
    Route::post('/products-link', [\App\Http\Controllers\Cloud\BranchProductsController::class, 'link']);
    Route::post('/products-update', [\App\Http\Controllers\Cloud\BranchProductsController::class, 'update']);
    Route::post('/products-cutout', [\App\Http\Controllers\Cloud\BranchProductsController::class, 'cutout']);
    Route::post('/products-ai', [\App\Http\Controllers\Cloud\BranchProductsController::class, 'ai']);
    Route::post('/products-ai-choose', [\App\Http\Controllers\Cloud\BranchProductsController::class, 'aiChoose']);
});

// جاهزية المتجر الإلكتروني: نفس الهيكل تحت store و ecommerce بـ api_token
foreach (['store', 'ecommerce'] as $ns) {
    Route::prefix("v1/$ns")->middleware('api.token')->group(function () {
        Route::get('/catalog', [\App\Http\Controllers\StoreApiController::class, 'catalog']);
        Route::get('/items/{key}', [\App\Http\Controllers\StoreApiController::class, 'item']);
        Route::get('/categories', [\App\Http\Controllers\StoreApiController::class, 'categories']);
        Route::get('/stock', [\App\Http\Controllers\StoreApiController::class, 'stock']);
        Route::post('/orders', [\App\Http\Controllers\StoreApiController::class, 'order']);
        Route::post('/webhook/orders', [\App\Http\Controllers\StoreApiController::class, 'order']);
    });
}
