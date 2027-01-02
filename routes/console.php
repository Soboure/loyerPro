<?php

use App\Contracts\SmsSender;
use App\Enums\UserRole;
use App\Exceptions\SmsNotSent;
use App\Models\User;
use App\Services\Billing\SubscriptionManager;
use App\Services\Notifications\Messenger;
use App\Services\Notifications\RentMessages;
use App\Services\Payments\GatewayCredentials;
use App\Services\Payments\SasPayGateway;
use App\Services\Rent\DueGenerator;
use App\Support\PasswordLink;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Commandes lancées par le planificateur (horaires en bas du fichier)
|--------------------------------------------------------------------------
*/

Artisan::command('loyers:echeances {--mois= : Mois à générer au format AAAA-MM (par défaut : mois en cours)}', function (DueGenerator $generator) {
    $option = $this->option('mois');

    if ($option && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $option)) {
        $this->error('Format attendu : AAAA-MM, par exemple 2027-01.');

        return 1;
    }

    $month = $option ? CarbonImmutable::createFromFormat('!Y-m', $option) : CarbonImmutable::today();
    $created = $generator->generateForMonth($month);

    $this->info("{$created} échéance(s) créée(s) pour {$month->format('Y-m')}.");

    return 0;
})->purpose('Crée les échéances du mois pour chaque bail actif');

Artisan::command('loyers:rappels', function (RentMessages $messages) {
    $result = $messages->daily();
    $this->info("{$result['overdue']} échéance(s) passée(s) en retard, {$result['reminders']} rappel(s) envoyé(s).");
})->purpose('Passe les échéances dépassées en retard et envoie les rappels J-3, J, J+3, J+7');

Artisan::command('loyers:resume {--mois= : Mois résumé au format AAAA-MM (par défaut : mois en cours)}', function (RentMessages $messages) {
    $month = $this->option('mois') ? CarbonImmutable::createFromFormat('!Y-m', $this->option('mois')) : CarbonImmutable::today();
    $sent = User::where('role', UserRole::Owner)->get()->filter(fn (User $owner) => $messages->monthlySummary($owner, $month))->count();
    $this->info("{$sent} résumé(s) envoyé(s) pour {$month->format('Y-m')}.");
})->purpose('Envoie le résumé mensuel WhatsApp à chaque propriétaire');

Artisan::command('notifications:relancer', function (Messenger $messenger) {
    $this->info($messenger->retryFailed().' message(s) relancé(s).');
})->purpose('Relance les messages WhatsApp échoués (3 tentatives au maximum)');

Artisan::command('abonnements:expirer', function (SubscriptionManager $subscriptions) {
    $this->info($subscriptions->expire().' abonnement(s) expiré(s).');
})->purpose('Repasse au plan Découverte les abonnements arrivés à échéance');

Artisan::command('abonnements:verifier', function (SubscriptionManager $subscriptions) {
    $this->info($subscriptions->recheckPending().' abonnement(s) activé(s).');
})->purpose('Relit les paiements SasPay en attente, au cas où un webhook ne serait pas arrivé');

/*
|--------------------------------------------------------------------------
| Commandes à lancer à la main (support, mise en service)
|--------------------------------------------------------------------------
*/

Artisan::command('loyerpro:saspay', function (SasPayGateway $saspay) {
    $credentials = GatewayCredentials::platform();
    if (config('payments.fake') || $credentials->provider !== 'saspay' || ! $credentials->secretKey) {
        $this->error('SasPay n\'est pas activé. Vérifiez PAYMENTS_FAKE=false, PLATFORM_PAYMENT_PROVIDER=saspay et PLATFORM_PAYMENT_SECRET_KEY, puis redéployez.');

        return 1;
    }

    $this->line('Mode : '.($credentials->sandbox ? 'essai (sandbox)' : 'réel').' · secret du webhook : '.($credentials->webhookSecret ? 'présent' : 'ABSENT'));

    try {
        $checkout = $saspay->createCheckout($credentials, 3000, 'Test LoyerPro, ne pas payer', route('billing'), ['test' => true], '+2290197000000');
        $status = $saspay->fetchStatus($credentials, $checkout->reference);
    } catch (HttpClientException|RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    $this->info("SasPay fonctionne : page de paiement créée, statut « {$status->status} ». Rien n'a été débité.");

    return 0;
})->purpose('Vérifie la connexion à SasPay sans rien débiter');

Artisan::command('loyerpro:admin {telephone : Numéro du super-admin} {--nom=Super admin}', function () {
    $phone = PhoneNumber::normalize($this->argument('telephone'));
    if (! $phone) {
        $this->error('Numéro invalide.');

        return 1;
    }

    $user = User::firstWhere('phone', $phone);
    if ($user && ! $this->confirm("{$user->name} existe déjà : le passer super-admin ?", true)) {
        return 1;
    }

    $password = $this->secret('Mot de passe (8 caractères minimum)');
    if (mb_strlen((string) $password) < 8) {
        $this->error('Mot de passe trop court.');

        return 1;
    }

    $user ??= new User(['name' => $this->option('nom'), 'phone' => $phone]);
    $user->forceFill(['role' => UserRole::Admin, 'password' => Hash::make($password), 'phone_verified_at' => now()])->save();
    $this->info("Super-admin prêt : {$phone}. Back-office : ".route('admin'));

    return 0;
})->purpose('Crée ou promeut le compte super-admin (back-office /admin)');

Artisan::command('loyerpro:mot-de-passe {telephone : Numéro du compte}', function () {
    $user = User::firstWhere('phone', PhoneNumber::normalize($this->argument('telephone')));
    if (! $user) {
        $this->error('Aucun compte avec ce numéro.');

        return 1;
    }

    $this->info("Lien pour {$user->name} ({$user->phone}), valable 7 jours et une seule fois :");
    $this->line(PasswordLink::for($user));
    $this->warn('Vérifiez que la personne est bien la propriétaire du compte avant de lui envoyer ce lien.');

    return 0;
})->purpose('Crée un lien pour choisir un nouveau mot de passe (mot de passe perdu, sans code SMS)');

Artisan::command('loyerpro:sms {telephone : Numéro qui recevra le SMS de test}', function (SmsSender $sms) {
    $phone = PhoneNumber::normalize($this->argument('telephone'));
    if (! $phone) {
        $this->error('Numéro invalide.');

        return 1;
    }

    try {
        $sms->send($phone, 'LoyerPro : ceci est un SMS de test.');
    } catch (SmsNotSent $e) {
        $this->error($e->getMessage());

        return 1;
    }

    $this->info('SMS confié au pilote « '.config('services.sms.driver')." » pour {$phone}.");

    return 0;
})->purpose('Envoie un vrai SMS de test avec le fournisseur configuré');

/*
|--------------------------------------------------------------------------
| Planning (fuseau de l'application : Africa/Porto-Novo)
|--------------------------------------------------------------------------
*/

Schedule::command('loyers:echeances')->monthlyOn(1, '06:00')->withoutOverlapping();
Schedule::command('loyers:rappels')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('loyers:resume')->monthlyOn(10, '09:00')->withoutOverlapping();
Schedule::command('notifications:relancer')->dailyAt('03:00')->withoutOverlapping();
Schedule::command('abonnements:verifier')->hourly()->withoutOverlapping();
Schedule::command('abonnements:expirer')->dailyAt('00:10');

// Sauvegarde chiffrée de la base (spatie/laravel-backup, config/backup.php).
// Sur Laravel Cloud, la base MySQL gérée est déjà sauvegardée chaque jour et le disque est temporaire.
if (! laravel_cloud()) {
    Schedule::command('backup:clean')->dailyAt('01:30');
    Schedule::command('backup:run --only-db')->dailyAt('02:00');
    Schedule::command('backup:monitor')->dailyAt('07:00');
}
