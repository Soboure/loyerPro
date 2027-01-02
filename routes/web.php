<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\FakeGatewayController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PlatformWebhookController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Livewire\Admin;
use App\Livewire\Auth\ChoosePassword;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Billing;
use App\Livewire\Collect;
use App\Livewire\Dashboard;
use App\Livewire\Exports;
use App\Livewire\Leases;
use App\Livewire\Pay\LeasePayment;
use App\Livewire\Properties;
use App\Livewire\Settings;
use App\Livewire\SubscriptionPay;
use App\Livewire\SubscriptionReturn;
use App\Livewire\Tenants;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Accueil : page de présentation pour les visiteurs, tableau de bord pour les connectés.
Route::get('/', LandingController::class)->name('home');

// Application installable (PWA) : manifest aux couleurs de la palette. Le service worker est public/sw.js.
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');

// Locataire, sans compte : liens signés envoyés sur WhatsApp.
Route::get('/payer/{lease}', LeasePayment::class)->middleware(['signed', 'throttle:30,1'])->name('pay.show');
Route::get('/q/{receipt}', [ReceiptController::class, 'public'])->middleware(['signed', 'throttle:30,1'])->name('receipts.public');

// Retour après le paiement d'un abonnement : lien à jeton, sans connexion (voir SubscriptionReturn).
Route::get('/abonnement/retour/{subscription}/{token}', SubscriptionReturn::class)->whereNumber('subscription')->middleware('throttle:30,1')->name('billing.return');

// Webhooks des fournisseurs (CSRF exclu dans bootstrap/app.php).
Route::post('/webhooks/paiements/{provider}/{account}', PaymentWebhookController::class)->middleware('throttle:120,1')->name('webhooks.payments');
// GET : page « OK » pour les fournisseurs qui testent l'adresse, et pour la vérifier soi-même dans un navigateur.
Route::get('/webhooks/abonnements', fn () => response('LoyerPro : adresse OK', 200, ['Content-Type' => 'text/plain; charset=UTF-8']));
Route::post('/webhooks/abonnements', PlatformWebhookController::class)->middleware('throttle:120,1')->name('webhooks.platform');
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->name('webhooks.whatsapp.verify');
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle'])->middleware('throttle:300,1')->name('webhooks.whatsapp');

// Passerelle simulée (PAYMENTS_FAKE=true uniquement).
if (config('payments.fake')) {
    Route::get('/test/passerelle/{reference}', [FakeGatewayController::class, 'show'])->name('fake-gateway.show');
    Route::post('/test/passerelle/{reference}', [FakeGatewayController::class, 'complete'])->name('fake-gateway.complete');
}

Route::middleware('guest')->group(function () {
    Route::get('/inscription', Register::class)->name('register');
    Route::get('/connexion', Login::class)->name('login');
    Route::get('/mot-de-passe-oublie', ForgotPassword::class)->name('password.forgot');
    // Lien signé créé par App\Support\PasswordLink (invitation d'un gestionnaire, mot de passe perdu).
    Route::get('/choisir-mot-de-passe/{user}/{version}', ChoosePassword::class)->middleware(['signed', 'throttle:30,1'])->name('password.choose');
});

Route::middleware('auth')->group(function () {
    Route::get('/tableau-de-bord', Dashboard::class)->name('dashboard');
    Route::get('/encaisser', Collect::class)->name('collect');
    Route::get('/biens', Properties\Index::class)->name('properties.index');
    Route::get('/biens/{property}', Properties\Show::class)->name('properties.show');
    Route::get('/locataires', Tenants\Index::class)->name('tenants.index');
    Route::get('/locataires/{tenant}', Tenants\Show::class)->name('tenants.show');
    Route::get('/baux/nouveau', Leases\Create::class)->name('leases.create');
    Route::get('/baux/{lease}', Leases\Show::class)->name('leases.show');
    Route::get('/quittances/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');
    Route::get('/parametres/encaissement', Settings\PaymentAccounts::class)->name('settings.payments');
    Route::get('/parametres/gestionnaires', Settings\Managers::class)->name('settings.managers');
    Route::get('/exports', Exports::class)->name('exports');
    Route::get('/abonnement', Billing::class)->name('billing');
    Route::get('/abonnement/payer/{plan}/{cycle}', SubscriptionPay::class)->name('billing.pay');

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/', Admin\Dashboard::class)->name('admin');
        Route::get('/modeles-whatsapp', Admin\Templates::class)->name('admin.templates');
    });
    Route::get('/exports/encaissements/{format}', [ExportController::class, 'collections'])->middleware('throttle:20,1')->name('exports.collections');

    Route::post('/deconnexion', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
