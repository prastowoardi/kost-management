<?php

use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\ReceiptController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentPageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicRegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\StorageSettingController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use App\Models\Room;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    $sisaKamar = Room::where('status', 'available')->count();
    $hargaMulai = Room::where('status', 'available')->min('price') ?? Room::min('price');

    $galleryPhotos = collect([
        ['src' => 'https://i.ibb.co.com/4ZkhL9Zr/Whats-App-Image-2026-03-10-at-21-57-52.jpg', 'title' => 'Tampak Depan'],
        ['src' => 'https://i.ibb.co.com/QFGbzM3M/Whats-App-Image-2026-03-10-at-21-57-51.jpg', 'title' => 'Teras'],
        ['src' => 'https://i.ibb.co.com/JwyyvbGV/Whats-App-Image-2026-03-10-at-21-57-49.jpg', 'title' => 'Kamar'],
        ['src' => 'https://i.ibb.co.com/84Kc6X01/Whats-App-Image-2026-03-10-at-21-57-50.jpg', 'title' => 'Kamar Mandi'],
    ]);

    $roomPhotos = Room::whereNotNull('images')
        ->orderBy('room_number')
        ->get(['room_number', 'images'])
        ->flatMap(function (Room $room) {
            $images = is_string($room->images) ? json_decode($room->images, true) : ($room->images ?? []);

            return collect($images)
                ->filter()
                ->map(fn (string $path) => [
                    'src' => \App\Support\MediaUrl::resolve($path),
                    'title' => 'Kamar '.$room->room_number,
                ]);
        })
        ->filter(fn (array $item) => ! empty($item['src']));

    $galleryPhotos = $galleryPhotos->concat($roomPhotos)->unique('src')->values()->all();

    return view('welcome', compact('sisaKamar', 'hargaMulai', 'galleryPhotos'));
});

// Obsolete: some browsers auto-request /favicon.ico; serve the brand mark as PNG.
Route::get('/favicon.ico', function () {
    return response()->file(app()->publicPath('serrata.png'));
});

// Halaman Pembayaran Publik (Tanpa Login)
Route::controller(PaymentPageController::class)->middleware('throttle:10,1')->group(function () {
    Route::get('/pay/{hash}', 'show')->name('public.pay');
    Route::post('/pay/{hash}/upload', 'upload')->name('public.pay.upload');
    Route::get('/pay/{hash}/success', 'success')->name('public.pay.success');
});

// Form register
Route::get('/join', [PublicRegistrationController::class, 'index'])->name('public.register')->middleware('throttle:10,1');
Route::post('/join', [PublicRegistrationController::class, 'store'])->name('public.register.store')->middleware('throttle:5,1');
Route::get('/join/success', [PublicRegistrationController::class, 'success'])->name('public.register.success');

Route::middleware(['auth', 'verified'])->group(function () {

    // Profile (Semua User)
    Route::controller(ProfileController::class)->group(function () {
        Route::get('/profile', 'edit')->name('profile.edit');
        Route::patch('/profile', 'update')->name('profile.update');
        Route::delete('/profile', 'destroy')->name('profile.destroy');
    });

    // Foto / Berkas KTP Penghuni (Akses terproteksi: admin, staff, atau penyewa bersangkutan)
    Route::get('tenants/{tenant}/photo', [TenantController::class, 'photo'])->name('tenants.photo');

    /* --- Role: ADMIN & STAFF --- */
    Route::middleware('role:admin,staff')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::post('/send-reminder', [App\Http\Controllers\DashboardController::class, 'sendReminder'])->name('send.reminder');

        // Kalender jadwal sewa
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');

        // Management Resources
        Route::resource('rooms', RoomController::class);
        Route::put('rooms/{room}/status', [RoomController::class, 'updateStatus'])->name('rooms.updateStatus');

        Route::resource('tenants', TenantController::class);
        Route::get('tenants/{tenant}/contract-pdf', [TenantController::class, 'contractPdf'])->name('tenants.contractPdf');

        Route::resource('payments', PaymentController::class);
        Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
        Route::put('payments/{payment}/status', [PaymentController::class, 'updateStatus'])->name('payments.updateStatus');
        Route::post('payments/{payment}/send-wa', [PaymentController::class, 'sendGatewayWA'])->name('payments.sendWa');

        Route::resource('facilities', FacilityController::class);
        Route::resource('complaints', ComplaintController::class);
        Route::put('complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])->name('complaints.updateStatus');

        // Finances (Clean Version)
        Route::prefix('finances')->name('finances.')->group(function () {
            Route::get('/', [FinanceController::class, 'index'])->name('index');
            Route::get('/dashboard', [FinanceController::class, 'dashboard'])->name('dashboard');
            Route::get('/report', [FinanceController::class, 'report'])->name('report');
            Route::get('/create', [FinanceController::class, 'create'])->name('create');
            Route::post('/', [FinanceController::class, 'store'])->name('store');
            Route::get('/{finance}', [FinanceController::class, 'show'])->name('show');
            Route::get('/{finance}/edit', [FinanceController::class, 'edit'])->name('edit');
            Route::put('/{finance}', [FinanceController::class, 'update'])->name('update');
            Route::delete('/{finance}', [FinanceController::class, 'destroy'])->name('destroy');
        });

        // Notifications
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::post('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
            Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('readAll');
        });

        // Reports
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/payments', [ReportController::class, 'payments'])->name('payments');
            Route::get('/finances', [ReportController::class, 'finances'])->name('finances');
        });

        // Broadcast & Chat
        Route::prefix('broadcast')->name('broadcast.')->group(function () {
            Route::get('/', [BroadcastController::class, 'index'])->name('index');
            Route::post('/send', [BroadcastController::class, 'send'])->name('send');
            Route::get('/history', [BroadcastController::class, 'history'])->name('history');
            Route::get('/chat/{id}', [BroadcastController::class, 'showChat'])->name('chat');
            Route::post('/send-personal', [BroadcastController::class, 'sendPersonal'])->name('send-personal');
        });
    });

    /* --- Role: ADMIN ONLY --- */
    Route::middleware('role:admin')->group(function () {
        // Logs & Audit Trail (Admin Only)
        Route::get('/logs', [LogController::class, 'index'])->name('admin.logs');
        Route::get('/logs/{log}/trace', [LogController::class, 'trace'])->name('admin.logs.trace');

        Route::resource('users', UserController::class);
        Route::put('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggleStatus');

        // Pengaturan Penyimpanan
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/storage', [StorageSettingController::class, 'index'])->name('storage');
            Route::post('/storage/switch', [StorageSettingController::class, 'switch'])->name('storage.switch');
            Route::post('/storage/migrate', [StorageSettingController::class, 'migrate'])->name('storage.migrate');

            // Backup Database
            Route::prefix('backup')->name('backup.')->group(function () {
                Route::get('/', [BackupController::class, 'index'])->name('index');
                Route::post('/', [BackupController::class, 'store'])->name('store');
                Route::get('/{name}/download', [BackupController::class, 'download'])->name('download');
                Route::delete('/{name}', [BackupController::class, 'destroy'])->name('destroy');
            });
        });
    });

    /* --- Role: TENANT ONLY (Akses utama penghuni via Mobile App API) --- */
    // Rute web khusus penghuni dinonaktifkan sementara untuk mencegah exception.
    // Penghuni mengelola pembayaran dan keluhan melalui aplikasi mobile.
    // Route::middleware('role:tenant')->prefix('tenant')->name('tenant.')->group(function () {
    //     Route::get('/dashboard', [TenantController::class, 'tenantDashboard'])->name('dashboard');
    //     Route::get('/payments', [TenantController::class, 'tenantPayments'])->name('payments');
    //     Route::get('/complaints', [ComplaintController::class, 'tenantComplaints'])->name('complaints');
    //     Route::post('/complaints', [ComplaintController::class, 'storeByTenant'])->name('complaints.store');
    // });
});

Route::middleware(['auth', 'verified', 'role:admin,staff'])->prefix('bo-admin')->name('admin.receipt.')->group(function () {
    Route::get('/receipt/create', [ReceiptController::class, 'manualCreate'])->name('create');
    Route::post('/receipt/store', [ReceiptController::class, 'manualStore'])->name('store');
    Route::get('/receipt/print/{id}', [ReceiptController::class, 'manualPrint'])->name('print');
    Route::get('/receipt/history', [ReceiptController::class, 'manualHistory'])->name('history');
});

// Route preview untuk melihat tampilan semua halaman error
Route::get('/preview-error/{code}', function ($code) {
    if (!view()->exists("errors.{$code}")) {
        abort(404);
    }

    return response()->view("errors.{$code}", [
        'exception' => new \Exception("Ini adalah contoh pesan kendala untuk testing error {$code}."),
    ], (int)$code);
})->where('code', '[0-9]+');

// Honeypot endpoints untuk menjebak bot scanner otomatis
require __DIR__.'/honeypot.php';

require __DIR__.'/auth.php';
