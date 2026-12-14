<?php

use App\Http\Controllers\Api\V1\MobileHrmController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [MobileHrmController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [MobileHrmController::class, 'logout']);
        Route::get('/me', [MobileHrmController::class, 'me']);

        Route::post('/attendance/punch', [MobileHrmController::class, 'remotePunch']);
        Route::get('/attendance/my', [MobileHrmController::class, 'myAttendance']);

        Route::get('/leave/my', [MobileHrmController::class, 'myLeaves']);
        Route::post('/leave/apply', [MobileHrmController::class, 'applyLeave']);

        Route::get('/payslips/my', [MobileHrmController::class, 'myPayslips']);
        Route::post('/movement', [MobileHrmController::class, 'submitMovement']);
        Route::post('/requisitions', [MobileHrmController::class, 'submitRequisition']);
    });
});
