<?php

namespace App\Support;

/**
 * Normalise un numéro saisi en E.164.
 *
 * - Numéro béninois à 10 chiffres (format 2024, commence par 01) : « 01 97 00 00 00 » -> +2290197000000
 * - Ancien format béninois à 8 chiffres : « 97 00 00 00 » -> +2290197000000 (ajout du préfixe 01)
 * - Numéro international (diaspora) : « +33 6 12 34 56 78 » ou « 0033… » -> +33612345678
 */
class PhoneNumber
{
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $raw = trim($input);
        $digits = preg_replace('/\D+/', '', $raw);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($raw, '+') || str_starts_with($digits, '00')) {
            $digits = ltrim(str_starts_with($raw, '+') ? $digits : substr($digits, 2), '0');
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '01')) {
            $digits = '229'.$digits;
        } elseif (strlen($digits) === 8) {
            $digits = '22901'.$digits;
        } else {
            return null;
        }

        // Un numéro béninois doit avoir 10 chiffres après l'indicatif.
        if (str_starts_with($digits, '229') && strlen($digits) === 11) {
            $digits = '22901'.substr($digits, 3);
        }

        if (str_starts_with($digits, '229') && ! preg_match('/^22901\d{8}$/', $digits)) {
            return null;
        }

        return preg_match('/^[1-9]\d{7,14}$/', $digits) ? '+'.$digits : null;
    }

    /** Message affiché quand le pays du numéro n'est pas encore desservi par SMS. */
    public const SMS_COUNTRY_MESSAGE = 'Ce pays n\'est pas encore disponible. Utilisez un numéro béninois, par exemple 01 97 00 00 00.';

    /** Le pays de ce numéro (E.164) fait-il partie de ceux où LoyerPro envoie des SMS (SMS_COUNTRIES) ? */
    public static function canReceiveSms(string $phone): bool
    {
        return str_starts_with($phone, '+')
            && in_array(true, array_map(fn (string $code) => str_starts_with($phone, '+'.$code), config('services.sms.countries')), true);
    }
}
