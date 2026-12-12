<?php

namespace App\Support;

/**
 * Palette de couleurs active : cookie « palette » (choix de comparaison) sinon APP_THEME.
 */
class Theme
{
    public const COOKIE = 'palette';

    private static ?string $override = null;

    public static function available(): array
    {
        return array_keys(config('theme.palettes'));
    }

    public static function isValid(?string $name): bool
    {
        return is_string($name) && in_array($name, self::available(), true);
    }

    public static function setOverride(?string $name): void
    {
        self::$override = self::isValid($name) ? $name : null;
    }

    public static function current(): string
    {
        if (self::$override) {
            return self::$override;
        }

        $default = config('theme.default');

        return self::isValid($default) ? $default : 'ocre';
    }

    /** Couleur hexadécimale de la palette active (PDF, meta theme-color). */
    public static function color(string $key): string
    {
        return config('theme.palettes.'.self::current().'.'.$key);
    }
}
