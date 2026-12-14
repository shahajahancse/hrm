<?php

use App\Http\Controllers\Api\V1\MobileHrmController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [MobileHrmController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [MobileHrmController::class, 'logout']);
        Route::get('/me', [MobileHrmController::class, 'me']);
        Route::get('/dashboard', [MobileHrmController::class, 'dashboard']);

        Route::post('/attendance/punch', [MobileHrmController::class, 'remotePunch']);
        Route::get('/attendance/my', [MobileHrmController::class, 'myAttendance']);

        Route::get('/leave/my', [MobileHrmController::class, 'myLeaves']);
        Route::post('/leave/apply', [MobileHrmController::class, 'applyLeave']);

        Route::get('/payslips/my', [MobileHrmController::class, 'myPayslips']);

        Route::get('/movement', [MobileHrmController::class, 'myMovements']);
        Route::post('/movement', [MobileHrmController::class, 'submitMovement']);

        Route::get('/requisitions', [MobileHrmController::class, 'myRequisitions']);
        Route::post('/requisitions', [MobileHrmController::class, 'submitRequisition']);

        Route::post('/lunch/request', [MobileHrmController::class, 'lunchRequest']);
        Route::get('/notices', [MobileHrmController::class, 'notices']);
        Route::get('/holidays', [MobileHrmController::class, 'holidays']);

        Route::get('/approvals/pending', [MobileHrmController::class, 'pendingApprovals']);
        Route::post('/approvals/leave/{application}', [MobileHrmController::class, 'approveLeave']);
    });
});
