<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GestionLocativeController;
use App\Http\Controllers\ImpersonationController;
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

Route::middleware(['auth', 'super-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [SuperAdminController::class, 'index'])->name('index');

    Route::get('/organisations', [AdminOrganisationController::class, 'index'])->name('organisations.index');
    Route::get('/organisations/export', [AdminOrganisationController::class, 'export'])->name('organisations.export');

    Route::prefix('organisations/{agence}')->whereNumber('agence')->name('organisations.')->group(function () {
        Route::get('/', [AdminOrganisationController::class, 'show'])->name('show');
        Route::put('/', [AdminOrganisationController::class, 'update'])->name('update');
        Route::post('/renouveler', [AdminOrganisationController::class, 'renew'])->name('renew');
        Route::post('/suspendre', [AdminOrganisationController::class, 'suspend'])->name('suspend');
        Route::post('/reactiver', [AdminOrganisationController::class, 'reactivate'])->name('reactivate');
        Route::post('/supprimer', [AdminOrganisationController::class, 'destroy'])->name('destroy');
        Route::post('/reinitialiser-mot-de-passe', [AdminOrganisationController::class, 'resetPassword'])->name('password');
        Route::post('/impersonner', [ImpersonationController::class, 'start'])->name('impersonate');
    });

    Route::get('/demandes', [SuperAdminController::class, 'requests'])->name('requests.index');
    Route::get('/paiements', [SuperAdminController::class, 'payments'])->name('payments.index');
    Route::get('/comptes/creer', [SuperAdminController::class, 'create'])->name('accounts.create');
    Route::post('/comptes', [SuperAdminController::class, 'store'])->name('accounts.store');
    Route::post('/demandes/{accountRequest}/rejeter', [SuperAdminController::class, 'rejectRequest'])
        ->whereNumber('accountRequest')
        ->name('requests.reject');
});

Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'deconnexion']);
    Route::post('/impersonation/quitter', [ImpersonationController::class, 'stop'])->name('impersonation.stop');
});

Route::middleware(['auth', 'agence.active'])->group(function () {
    Route::get('/accueil', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/biens', [DashboardController::class, 'storeBien'])->name('biens.store');
    Route::get('/parametres', [DashboardController::class, 'settings'])->name('settings');
    Route::post('/parametres/type', [DashboardController::class, 'changeType'])->name('settings.type');
    Route::post('/parametres/profil', [ProfileController::class, 'update'])->name('settings.profile');
    Route::post('/parametres/mot-de-passe', [ProfileController::class, 'password'])->name('settings.password');
    Route::get('/{module}', [GestionLocativeController::class, 'index'])
        ->whereIn('module', ['proprietaires', 'locataires', 'biens', 'contrats', 'paiements'])
        ->name('module');
    Route::get('/{module}/creer', [GestionLocativeController::class, 'form'])
        ->whereIn('module', ['proprietaires', 'locataires', 'contrats', 'paiements'])
        ->name('location.create');
    Route::post('/{module}', [GestionLocativeController::class, 'save'])
        ->whereIn('module', ['proprietaires', 'locataires', 'contrats', 'paiements'])
        ->name('location.store');
    Route::get('/{module}/{id}/modifier', [GestionLocativeController::class, 'form'])
        ->whereIn('module', ['proprietaires', 'locataires', 'contrats', 'paiements'])
        ->whereNumber('id')
        ->name('location.edit');
    Route::put('/{module}/{id}', [GestionLocativeController::class, 'save'])
        ->whereIn('module', ['proprietaires', 'locataires', 'contrats', 'paiements'])
        ->whereNumber('id')
        ->name('location.update');
    Route::delete('/{module}/{id}', [GestionLocativeController::class, 'destroy'])
        ->whereIn('module', ['proprietaires', 'locataires', 'contrats', 'paiements'])
        ->whereNumber('id')
        ->name('location.destroy');
});
