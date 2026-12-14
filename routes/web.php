<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccessControlController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Auth\TokenAuthController;

Route::get('/auth/sso/callback', [TokenAuthController::class, 'callback'])
    ->name('auth.token-login');

Route::middleware('web')->group(function () {
    Route::get('/', [AuthController::class, 'showLoginForm'])->name('home');
    Route::get('/signin', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});


///////////   View Routes   ///////////
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/home', 'home')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/ejo', function () {
        return redirect()->to('/ejo-engineer');
    })->name('ejo.index');
    Route::get('/ejo/dashboard', function () {
        return redirect()->to('/ejo-engineer');
    })->name('ejo.dashboard');
    Route::get('/ejo/create', function () {
        return redirect()->to('/ejo-engineer');
    });

    Route::get('/ejo/{id}', function ($id) {
        return redirect()->to('/ejo-engineer');
    });

    // ── User Profile & Password Update ──
    Route::prefix('profile')->as('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'index'])->name('index');
        Route::post('/update', [ProfileController::class, 'update'])->name('update');
        Route::post('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    });

    Route::middleware(['auth', 'access'])->group(function () {
        Route::prefix('users')->as('users.')->group(function () {
            Route::get('/index', [AuthController::class, 'manage_user'])->name('index');
            Route::get('/data', [AuthController::class, 'getUsers'])->name('get'); // API untuk DataTables
            Route::post('/', [AuthController::class, 'store'])->name('store'); // Simpan user baru
            Route::get('/edit/{id}', [AuthController::class, 'edit'])->name('edit'); // Ambil data user untuk edit
            Route::post('/{id}', [AuthController::class, 'update'])->name('update'); // Update user
            Route::delete('/{id}', [AuthController::class, 'destroy'])->name('destroy'); // Hapus user
        });

        // ── Manajemen Role & Permission (Hanya Admin) ──
        Route::prefix('access-control')->as('access-control.')
            ->middleware('role:admin')
            ->group(function () {
                Route::get('/', [AccessControlController::class, 'index'])->name('index');
                Route::get('/data', [AccessControlController::class, 'getData'])->name('data');
                // Permission CRUD
                Route::post('/permissions', [AccessControlController::class, 'storePermission'])->name('permissions.store');
                Route::put('/permissions/{id}', [AccessControlController::class, 'updatePermission'])->name('permissions.update');
                Route::delete('/permissions/{id}', [AccessControlController::class, 'destroyPermission'])->name('permissions.destroy');
                // Role CRUD
                Route::post('/roles', [AccessControlController::class, 'storeRole'])->name('roles.store');
                Route::put('/roles/{id}', [AccessControlController::class, 'updateRole'])->name('roles.update');
                Route::delete('/roles/{id}', [AccessControlController::class, 'destroyRole'])->name('roles.destroy');
                // User Permissions Mapping
                Route::get('/user/{id}', [AccessControlController::class, 'getUserAccess'])->name('user.get');
                Route::post('/user/{id}', [AccessControlController::class, 'updateUserAccess'])->name('user.update');
            });
    });

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notif/refresh', [NotificationController::class, 'refresh'])->name('notif.refresh');
    Route::delete('/notif/delete/{id}', [NotificationController::class, 'destroy'])->name('notif.delete');
    Route::delete('/notif/delete-all', [NotificationController::class, 'destroyAll'])->name('notif.delete-all');


    // Kalibrasi Routes
    @include 'kalibrasi/kalibrasi.php';
    @include('boiler/boiler.php');
    @include('kpi/kpi.php');
    // End Kalibrasi Routes

    ////////// Scoring Mesin Routes ///////////
    @include 'scoring/scoring-routes.php';
    @include 'utility/listrik-routes.php';
    @include 'utility/air-routes.php';
    @include 'utility/wwtp-routes.php';
    @include 'utility/chemical-routes.php';
    @include 'utility/master-utility-routes.php';
    @include 'utility/dashboard.php';
    @include 'utility/esp-routes.php';
    @include 'utility/water-softener-routes.php';
    @include 'utility/capacitor-bank-routes.php';
    @include 'utility/warming-up-genset-routes.php';
    @include 'utility/mdp-routes.php';
    @include 'utility/plts-routes.php';
    @include 'utility/compressor-routes.php';
    @include 'utility/cooling-tower-routes.php';
    @include 'utility/reverse-osmosis-routes.php';
    @include 'utility/agenda-ro-ws-routes.php';
    @include 'utility/agenda-tank-farm-routes.php';
    @include 'utility/agenda-ahu-routes.php';
    @include 'utility/pemantauan-pompa-utility-routes.php';
    @include 'utility/agenda-cooling-tower-routes.php';
    @include 'utility/agenda-compressor-routes.php';
    @include 'utility/analisis-utility-routes.php';
    @include 'utility/ahu-routes.php';
    @include 'utility/boiler-routes.php';
    @include 'utility/history-card-routes.php';
    @include 'utility/project-utility-routes.php';
    @include 'ejo/ejo-routes.php';
    @include 'project/project_routes.php';

    //////////    End View Routes   ///////////

    @include('boiler/boiler.php');
    @include 'epr/epr-routes.php';
    @include('maintenance/maintenance.php');
});

@include 'ejo/ejo-engineer-routes.php';
