<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Affichage des montants et des mois, identique dans les pages, les PDF et les messages. */
class Format
{
    /** 30000 -> « 30 000 ». L'unité (F ou FCFA) s'ajoute à côté. */
    public static function amount(int|float|null $amount): string
    {
        return number_format((float) $amount, 0, ',', ' ');
    }

    /** Période d'une échéance : « 2027-03 » -> « mars 2027 ». */
    public static function month(string $period): string
    {
        return CarbonImmutable::createFromFormat('!Y-m', $period)->locale('fr')->translatedFormat('F Y');
    }
}
