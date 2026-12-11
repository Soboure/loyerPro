<?php

namespace App\Contracts;

/**
 * Passerelle SMS (OTP). Une classe par fournisseur, choisie par SMS_DRIVER.
 */
interface SmsSender
{
    /**
     * @param  string  $phone  Numéro au format E.164 (ex. +2290197000000)
     */
    public function send(string $phone, string $message): void;
}
