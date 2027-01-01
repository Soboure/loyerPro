<?php

namespace App\Contracts;

use App\Exceptions\SmsNotSent;

/**
 * Passerelle SMS (OTP). Une classe par fournisseur, choisie par SMS_DRIVER.
 */
interface SmsSender
{
    /**
     * @param  string  $phone  Numéro au format E.164 (ex. +2290197000000)
     *
     * @throws SmsNotSent si le message n'a pas été accepté
     */
    public function send(string $phone, string $message): void;
}
