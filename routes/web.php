<?php

use App\Http\Controllers\AbonnementController;
use App\Http\Controllers\AccountRequestController;
use App\Http\Controllers\AdminOrganisationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipeController;
use App\Http\Controllers\EspaceLectureController;
use App\Http\Controllers\GestionLocativeController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuiviLoyersController;
use App\Http\Controllers\SuperAdminController;
use App\Models\Agence;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'formules' => Agence::FORMULES,
    ]);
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
Route::post('/webhooks/paiement-abonnement', [AbonnementController::class, 'webhook'])
    ->name('webhooks.abonnement');
Route::middleware('guest')->group(function () {
    Route::view('/connexion', 'connexion')->name('login');
    Route::post('/connexion', [AuthController::class, 'connexion'])->middleware('throttle:5,1');
    Route::get('/mot-de-passe-oublie', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reinitialiser-mot-de-passe/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reinitialiser-mot-de-passe', [PasswordResetController::class, 'updatePassword'])->name('password.update');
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
    Route::put('/biens/{id}', [DashboardController::class, 'updateBien'])->whereNumber('id')->name('biens.update');
    Route::get('/parametres', [DashboardController::class, 'settings'])->name('settings');
    Route::post('/parametres/type', [DashboardController::class, 'changeType'])->name('settings.type');
    Route::post('/parametres/profil', [ProfileController::class, 'update'])->name('settings.profile');
    Route::post('/parametres/mot-de-passe', [ProfileController::class, 'password'])->name('settings.password');
    Route::get('/abonnement', [AbonnementController::class, 'index'])->name('abonnement.index');
    Route::post('/abonnement/payer', [AbonnementController::class, 'payer'])->name('abonnement.payer');
    Route::get('/abonnement/checkout/{reference}', [AbonnementController::class, 'checkout'])->name('abonnement.checkout');
    Route::post('/abonnement/checkout/{reference}/simuler', [AbonnementController::class, 'simuler'])->name('abonnement.simuler');
    Route::get('/equipe', [EquipeController::class, 'index'])->name('equipe.index');
    Route::post('/equipe', [EquipeController::class, 'store'])->name('equipe.store');
    Route::post('/equipe/acces-lecture', [EquipeController::class, 'storeLectureSeule'])->name('equipe.lecture');
    Route::put('/equipe/{agent}', [EquipeController::class, 'update'])->whereNumber('agent')->name('equipe.update');
    Route::delete('/equipe/{agent}', [EquipeController::class, 'destroy'])->whereNumber('agent')->name('equipe.destroy');
    Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
    Route::get('/espace', [EspaceLectureController::class, 'index'])->name('espace.index');
    Route::get('/espace/quittance/{id}', [EspaceLectureController::class, 'quittance'])
        ->whereNumber('id')
        ->name('espace.quittance');
    Route::get('/impayes', [SuiviLoyersController::class, 'impayes'])->name('impayes.index');
    Route::post('/impayes/{bailId}/rappeler', [SuiviLoyersController::class, 'rappeler'])
        ->whereNumber('bailId')
        ->name('impayes.rappeler');
    Route::get('/reversements', [SuiviLoyersController::class, 'reversements'])->name('reversements.index');
    Route::get('/paiements/{id}/quittance', [SuiviLoyersController::class, 'quittance'])
        ->whereNumber('id')
        ->name('paiements.quittance');
    Route::post('/paiements/{id}/quittance/email', [SuiviLoyersController::class, 'envoyerQuittanceEmail'])
        ->whereNumber('id')
        ->name('paiements.quittance.email');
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
