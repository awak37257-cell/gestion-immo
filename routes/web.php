<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\AccountRequestController;
use App\Http\Controllers\AdminOrganisationController;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/demo', function () {
    return view('demo');
})->name('demo');
Route::get('/demo/video', function () {
    $path = public_path('videos/immosuite-demo.mp4');

    abort_unless(is_file($path), 404);

    return response()->file($path, [
        'Content-Type' => 'video/mp4',
        'Accept-Ranges' => 'bytes',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('demo.video');
Route::post('/demande-compte', [AccountRequestController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('account-request.store');
Route::middleware('guest')->group(function () {
    Route::view('/connexion', 'connexion')->name('login');
    Route::post('/connexion', [AuthController::class, 'connexion'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/accueil', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/admin', [SuperAdminController::class, 'index'])->name('admin.index');
    Route::get('/admin/organisations', [AdminOrganisationController::class, 'index'])->name('admin.organisations.index');
    Route::get('/admin/organisations/{agence}', [AdminOrganisationController::class, 'show'])
        ->whereNumber('agence')
        ->name('admin.organisations.show');
    Route::post('/admin/organisations/{agence}/renouveler', [AdminOrganisationController::class, 'renew'])
        ->whereNumber('agence')
        ->name('admin.organisations.renew');
    Route::post('/admin/organisations/{agence}/suspendre', [AdminOrganisationController::class, 'suspend'])
        ->whereNumber('agence')
        ->name('admin.organisations.suspend');
    Route::post('/admin/organisations/{agence}/reactiver', [AdminOrganisationController::class, 'reactivate'])
        ->whereNumber('agence')
        ->name('admin.organisations.reactivate');
    Route::post('/admin/organisations/{agence}/supprimer', [AdminOrganisationController::class, 'destroy'])
        ->whereNumber('agence')
        ->name('admin.organisations.destroy');
    Route::get('/admin/demandes', [SuperAdminController::class, 'requests'])->name('admin.requests.index');
    Route::get('/admin/paiements', [SuperAdminController::class, 'payments'])->name('admin.payments.index');
    Route::get('/admin/comptes/creer', [SuperAdminController::class, 'create'])->name('admin.accounts.create');
    Route::post('/admin/comptes', [SuperAdminController::class, 'store'])->name('admin.accounts.store');
    Route::post('/admin/demandes/{accountRequest}/rejeter', [SuperAdminController::class, 'rejectRequest'])
        ->whereNumber('accountRequest')
        ->name('admin.requests.reject');
    Route::post('/biens', [DashboardController::class, 'storeBien'])->name('biens.store');
    Route::get('/parametres', [DashboardController::class, 'settings'])->name('settings');
    Route::post('/parametres/type', [DashboardController::class, 'changeType'])->name('settings.type');
    Route::get('/{module}', [DashboardController::class, 'module'])
        ->whereIn('module', ['proprietaires', 'locataires', 'biens', 'contrats', 'paiements'])
        ->name('module');
    Route::post('/deconnexion', [AuthController::class, 'deconnexion']);
});
