<?php

use App\Http\Controllers\Api\V1\MemberController;
use App\Http\Controllers\Api\V1\SignedTokenController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', function (Request $request) {
            return $request->user();
        });

        Route::get('/members', [MemberController::class, 'index'])
            ->middleware('ability:read')
            ->name('api.v1.members.index');

        Route::post('/signed-tokens/verify', [SignedTokenController::class, 'verify'])
            ->middleware(['ability:verify-tokens', 'throttle:60,1'])
            ->name('api.v1.signed-tokens.verify');
    });
});
