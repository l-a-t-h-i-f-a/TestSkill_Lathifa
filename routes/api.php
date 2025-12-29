<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\GameTopupController;

Route::post('/test', function (Request $request) {
    return response()->json([
        'status' => 'success',
        'message' => 'API jalan',
        'data' => $request->all()
    ]);
});
Route::post('/game/topup/order', [GameTopupController::class, 'createOrder']);
Route::post('/game/topup/order', [GameTopupController::class, 'createOrder']);
Route::post('/game/topup/callback', [GameTopupController::class, 'processCallback']);
Route::post('/game/topup/callback/trigger', [GameTopupController::class, 'triggerCallback']);