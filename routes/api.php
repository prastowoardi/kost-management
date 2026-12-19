<?php

use App\Http\Controllers\Api\Admin\AdminComplaintController;
use App\Http\Controllers\Api\Admin\AdminPaymentController;
use App\Http\Controllers\Api\Admin\AdminRoomController;
use App\Http\Controllers\Api\Admin\AdminTenantController;
use App\Http\Controllers\Api\Admin\FinanceController;
use App\Http\Controllers\Api\Admin\LogController as AdminLogController;
use App\Http\Controllers\Api\Admin\StatsController;
use App\Http\Controllers\Api\AppReleaseController;
use App\Http\Controllers\Api\ClientLogController;
use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileComplaintController;
use App\Http\Controllers\Api\MobilePaymentController;
use App\Http\Controllers\Api\MobileTenantController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [MobileAuthController::class, 'login'])->middleware('throttle:5,1');
Route::get('health', function () {
    return response()->json(['status' => 'OK']);
});
Route::get('/app-version', [AppReleaseController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/me', [MobileTenantController::class, 'getProfile']);

    Route::get('/tenant/payments', [MobilePaymentController::class, 'getHistory']);
    Route::post('/payments/upload', [MobilePaymentController::class, 'uploadProof']);
    Route::get('/tenant/payments/{id}', [MobilePaymentController::class, 'show']);

    Route::post('/log/client', [ClientLogController::class, 'store'])->middleware('throttle:20,1');

    Route::get('/complaints', [MobileComplaintController::class, 'index']);
    Route::post('/complaints', [MobileComplaintController::class, 'store']);
    Route::get('/complaints/{id}', [MobileComplaintController::class, 'show']);

    Route::post('/change-password', [MobileAuthController::class, 'changePassword']);
    Route::post('/logout', [MobileAuthController::class, 'logout']);

    Route::post('/update-push-token', function (Request $request) {
        $request->validate(['token' => 'required']);
        \App\Models\User::where('expo_push_token', $request->token)
            ->where('id', '!=', $request->user()->id)
            ->update(['expo_push_token' => null]);
        $request->user()->update(['expo_push_token' => $request->token]);
        \App\Helpers\LogHelper::log('UPDATE_PUSH_TOKEN', 'User '.$request->user()->name.' memperbarui Push Token device');

        return response()->json(['message' => 'Token updated', 'token' => $request->token]);
    });

    Route::post('/test-push-notification', function (Request $request) {
        $user = $request->user();
        if (! $user->expo_push_token) {
            return response()->json([
                'status' => 'error',
                'message' => 'User belum memiliki Push Token. Pastikan sudah membuka aplikasi di HP fisik dan mengizinkan notifikasi.',
            ], 400);
        }

        $service = app(\App\Services\PushNotificationService::class);
        $success = $service->send(
            $user->expo_push_token,
            '🔔 Test Notifikasi Serrata Kost',
            'Halo ' . $user->name . '! Notifikasi berhasil diterima di HP Anda. Integrasi push notification aktif!',
            ['type' => 'test_notification', 'timestamp' => now()->toIso8601String()]
        );

        return response()->json([
            'status' => $success ? 'success' : 'error',
            'message' => $success ? 'Notifikasi berhasil dikirim!' : 'Gagal mengirim notifikasi via Expo service',
            'token' => $user->expo_push_token,
        ]);
    });
});

Route::middleware(['auth:sanctum', 'role:admin,staff'])
    ->prefix('admin')
    ->as('admin.')
    ->group(function () {

        Route::get('/tenants/{uuid}/photo', [AdminTenantController::class, 'photo']);

        Route::get('/stats', [StatsController::class, 'index']);
        Route::post('/send-reminder', [StatsController::class, 'sendReminder']);

        Route::get('/payments/pending', function () {
            return \App\Models\Payment::with(['tenant.user', 'room'])
                ->where('status', 'pending')->get();
        });

        Route::post('/payments/store', [AdminPaymentController::class, 'store']);
        Route::get('/payments/{uuid}', [AdminPaymentController::class, 'show']);
        Route::post('/payments/{uuid}/verify', [MobilePaymentController::class, 'verifyPayment']);

        Route::get('/complaints', [AdminComplaintController::class, 'index']);
        Route::get('/complaints/{id}', [AdminComplaintController::class, 'show']);
        Route::patch('/complaints/{id}/status', [AdminComplaintController::class, 'updateStatus']);
        Route::post('/complaints/{id}/respond', [AdminComplaintController::class, 'respond']);

        Route::get('/tenants', [AdminTenantController::class, 'index']);
        Route::get('/tenants/active', [AdminTenantController::class, 'activeTenants']);
        Route::get('/rooms', [AdminRoomController::class, 'index']);
        Route::get('/rooms/available', [AdminTenantController::class, 'availableRooms']);
        Route::get('/rooms/facilities', [AdminRoomController::class, 'facilities']);
        Route::post('/rooms', [AdminRoomController::class, 'store']);
        Route::get('/rooms/{uuid}', [AdminRoomController::class, 'show']);
        Route::match(['put', 'patch', 'post'], '/rooms/{uuid}', [AdminRoomController::class, 'update']);
        Route::put('/rooms/{uuid}/status', [AdminRoomController::class, 'updateStatus']);
        Route::delete('/rooms/{uuid}', [AdminRoomController::class, 'destroy']);
        Route::post('/tenants/store', [AdminTenantController::class, 'store']);
        Route::match(['put', 'patch', 'post'], '/tenants/update/{uuid}', [AdminTenantController::class, 'update']);
        Route::post('/tenants/delete/{uuid}', [AdminTenantController::class, 'destroy']);
        Route::get('/tenants/{uuid}/payments', [AdminTenantController::class, 'payments']);

        Route::middleware('role:admin')->group(function () {
            Route::post('/app-release', [AppReleaseController::class, 'store']);
            Route::get('/logs/stats', [AdminLogController::class, 'stats']);
            Route::get('/logs', [AdminLogController::class, 'index']);
            Route::get('/logs/{id}', [AdminLogController::class, 'show']);
            Route::get('/logs/{id}/trace', [AdminLogController::class, 'trace']);
        });

        Route::get('/categories', [FinanceController::class, 'getApiCategories']);
        Route::match(['put', 'patch', 'post'], '/finances/{id}', [FinanceController::class, 'update']);
        Route::apiResource('/finances', FinanceController::class);
    });
