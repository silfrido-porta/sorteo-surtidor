<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\PublicController;
use App\Http\Middleware\EnsurePromotionOpen;
use Illuminate\Support\Facades\Route;

// ---------- Sitio público ----------
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/participar', [EntryController::class, 'create'])->name('participate');
Route::post('/participar', [EntryController::class, 'store'])
    ->middleware([EnsurePromotionOpen::class, 'throttle:participar'])
    ->name('participate.store');
Route::get('/participacion-registrada', [EntryController::class, 'thanks'])->name('thanks');
Route::get('/bases-y-condiciones', [PublicController::class, 'terms'])->name('terms');
Route::get('/privacidad', [PublicController::class, 'privacy'])->name('privacy');
Route::get('/ganadores', [PublicController::class, 'winners'])->name('winners');

// ---------- Panel de administración ----------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/ingresar', [Admin\AuthController::class, 'show'])->name('login');
        Route::post('/ingresar', [Admin\AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/salir', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/participaciones', [Admin\EntryController::class, 'index'])->name('entries.index');
        Route::get('/participaciones/exportar', [Admin\EntryController::class, 'export'])->name('entries.export');
        Route::get('/participaciones/{entry}', [Admin\EntryController::class, 'show'])->name('entries.show');
        Route::get('/participaciones/{entry}/comprobante', [Admin\EntryController::class, 'receipt'])->name('entries.receipt');
        Route::patch('/participaciones/{entry}/aprobar', [Admin\EntryController::class, 'approve'])->name('entries.approve');
        Route::patch('/participaciones/{entry}/rechazar', [Admin\EntryController::class, 'reject'])->name('entries.reject');
        Route::patch('/participaciones/{entry}/pendiente', [Admin\EntryController::class, 'reset'])->name('entries.reset');

        Route::get('/sorteo', [Admin\DrawController::class, 'index'])->name('draws.index');
        Route::post('/sorteo', [Admin\DrawController::class, 'store'])->middleware('throttle:login')->name('draws.store');
        Route::get('/sorteo/{draw}', [Admin\DrawController::class, 'show'])->name('draws.show');
        Route::get('/sorteo/{draw}/acta', [Admin\DrawController::class, 'certificate'])->name('draws.certificate');
        Route::get('/sorteo/{draw}/padron', [Admin\DrawController::class, 'pool'])->name('draws.pool');
        Route::patch('/sorteo/{draw}/publicar', [Admin\DrawController::class, 'publish'])->name('draws.publish');
        Route::patch('/sorteo/{draw}/anular', [Admin\DrawController::class, 'void'])->name('draws.void');

        Route::get('/estaciones', [Admin\StationController::class, 'index'])->name('stations.index');
        Route::post('/estaciones', [Admin\StationController::class, 'store'])->name('stations.store');
        Route::patch('/estaciones/{station}', [Admin\StationController::class, 'update'])->name('stations.update');

        Route::get('/actividad', Admin\ActivityController::class)->name('activity');
    });
});
