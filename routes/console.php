<?php

use App\Services\Rent\DueGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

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

// Cahier des charges : le 1er du mois à 6 h (fuseau de l'application, Africa/Porto-Novo).
Schedule::command('loyers:echeances')->monthlyOn(1, '06:00')->withoutOverlapping();
