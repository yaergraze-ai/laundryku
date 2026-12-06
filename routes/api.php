<?php

use App\Http\Controllers\Api\MidtransWebhookController;
use App\Http\Controllers\Api\V1\LaundryApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/health', [LaundryApiController::class, 'health'])->name('health');
    Route::get('/services', [LaundryApiController::class, 'services'])->name('services');
    Route::get('/track/{ticket}', [LaundryApiController::class, 'track'])->middleware('throttle:40,1')->name('track');
});

Route::post('/midtrans/notification', [MidtransWebhookController::class, 'handle'])->name('api.midtrans.notification');
