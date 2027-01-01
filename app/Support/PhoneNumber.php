<?php

namespace App\Support;

use App\Models\User;

/**
 * Normalise un numéro saisi en E.164.
 *
 * - Avec indicatif : « +33 6 12 34 56 78 » ou « 0033… » -> +33612345678, quel que soit le pays choisi
 * - Sans indicatif : le numéro est lu selon le pays choisi (Bénin par défaut)
 * - Bénin : 10 chiffres (« 01 97 00 00 00 »), ou ancien format à 8 chiffres (ajout du préfixe 01)
 *
 * Le pays compte : « 01 02 03 04 05 » est un numéro valide au Bénin comme en Côte d'Ivoire.
 */
class PhoneNumber
{
    public const DEFAULT_COUNTRY = '229';

    /** Pays absent de la liste : le numéro doit alors commencer par +. */
    public const OTHER = 'autre';

    public const INVALID_MESSAGE = 'Numéro invalide. Vérifiez-le, ou commencez par l\'indicatif du pays, par exemple +229.';

    /**
     * Indicatif => [nom, motif du numéro national, 0 initial à retirer, pays où se trouvent les logements].
     * Le 0 initial fait partie du numéro en Côte d'Ivoire et au Congo, mais pas en France.
     */
    private const COUNTRIES = [
        '229' => ['🇧🇯 Bénin', '/^(01)?\d{8}$/', false, true],
        '226' => ['🇧🇫 Burkina Faso', '/^\d{8}$/', false, true],
        '237' => ['🇨🇲 Cameroun', '/^[26]\d{8}$/', false, true],
        '236' => ['🇨🇫 Centrafrique', '/^\d{8}$/', false, true],
        '242' => ['🇨🇬 Congo', '/^0\d{8}$/', false, true],
        '243' => ['🇨🇩 Congo (RDC)', '/^\d{9}$/', true, true],
        '225' => ['🇨🇮 Côte d\'Ivoire', '/^\d{10}$/', false, true],
        '241' => ['🇬🇦 Gabon', '/^\d{7,8}$/', true, true],
        '224' => ['🇬🇳 Guinée', '/^\d{9}$/', false, true],
        '223' => ['🇲🇱 Mali', '/^\d{8}$/', false, true],
        '227' => ['🇳🇪 Niger', '/^\d{8}$/', false, true],
        '221' => ['🇸🇳 Sénégal', '/^\d{9}$/', false, true],
        '235' => ['🇹🇩 Tchad', '/^\d{8}$/', false, true],
        '228' => ['🇹🇬 Togo', '/^\d{8}$/', false, true],
        '233' => ['🇬🇭 Ghana', '/^\d{9}$/', true, true],
        '234' => ['🇳🇬 Nigeria', '/^\d{10}$/', true, true],
        '33' => ['🇫🇷 France', '/^[67]\d{8}$/', true, false],
        '32' => ['🇧🇪 Belgique', '/^4\d{8}$/', true, false],
        '41' => ['🇨🇭 Suisse', '/^7\d{8}$/', true, false],
        '49' => ['🇩🇪 Allemagne', '/^1\d{9,10}$/', true, false],
        '39' => ['🇮🇹 Italie', '/^3\d{8,9}$/', false, false],
        '34' => ['🇪🇸 Espagne', '/^[67]\d{8}$/', false, false],
        '44' => ['🇬🇧 Royaume-Uni', '/^7\d{9}$/', true, false],
        '1' => ['🇨🇦 🇺🇸 Canada, États-Unis', '/^[2-9]\d{9}$/', false, false],
    ];

    public static function normalize(?string $input, string $country = self::DEFAULT_COUNTRY): ?string
    {
        $raw = trim((string) $input);
        $digits = preg_replace('/\D+/', '', $raw);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($raw, '+') || str_starts_with($digits, '00')) {
            return self::international(ltrim(str_starts_with($raw, '+') ? $digits : substr($digits, 2), '0'));
        }

        if (! isset(self::COUNTRIES[$country])) {
            return null;
        }

        // Indicatif tapé sans le « + » : « 225 07 01 02 03 04 ».
        $national = self::national($digits, $country)
            ?? (str_starts_with($digits, $country) ? self::national(substr($digits, strlen($country)), $country) : null);

        return $national === null ? null : '+'.$country.$national;
    }

    /** Numéro saisi par un propriétaire connecté (locataire, gestionnaire, MoMo), lu selon son pays. */
    public static function normalizeFor(User $owner, ?string $input): ?string
    {
        return self::normalize($input, self::localCountry($owner->phone));
    }

    /** @return array<string, string> Indicatif => libellé, pour la liste « Pays » */
    public static function countryOptions(): array
    {
        $options = [];
        foreach (self::COUNTRIES as $code => [$name]) {
            $options[(string) $code] = "{$name} (+{$code})";
        }

        return $options + [self::OTHER => 'Autre pays (commencer par +)'];
    }

    /**
     * Pays par défaut pour les numéros saisis par un propriétaire connecté (locataires, gestionnaires).
     * Un propriétaire de la diaspora (+33…) a ses logements au Bénin : ses locataires restent au Bénin.
     */
    public static function localCountry(?string $phone): string
    {
        foreach (self::COUNTRIES as $code => [, , , $local]) {
            if ($local && str_starts_with((string) $phone, '+'.$code)) {
                return (string) $code;
            }
        }

        return self::DEFAULT_COUNTRY;
    }

    /** Ce numéro (E.164) peut-il recevoir un code ? Tous les pays, sauf si SMS_COUNTRIES en fixe une liste. */
    public static function canReceiveSms(string $phone): bool
    {
        $allowed = config('services.sms.countries');

        return ! $allowed || str_starts_with($phone, '+') && preg_match('/^\+('.implode('|', array_map('preg_quote', $allowed)).')/', $phone) === 1;
    }

    private static function national(string $digits, string $country): ?string
    {
        [, $pattern, $dropZero] = self::COUNTRIES[$country];

        if ($dropZero && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }
        if (! preg_match($pattern, $digits)) {
            return null;
        }

        return $country === '229' && strlen($digits) === 8 ? '01'.$digits : $digits;
    }

    private static function international(string $digits): ?string
    {
        if (str_starts_with($digits, '229')) {
            $national = self::national(substr($digits, 3), '229');

            return $national === null ? null : '+229'.$national;
        }

        // « +33 06 12 34 56 78 » : le 0 est en trop.
        foreach (self::COUNTRIES as $code => [, , $dropZero]) {
            if ($dropZero && str_starts_with($digits, $code.'0')) {
                $digits = $code.substr($digits, strlen((string) $code) + 1);
                break;
            }
        }

        return preg_match('/^[1-9]\d{7,14}$/', $digits) ? '+'.$digits : null;
    }
}
