<?php

namespace App\Enums;

/** Rôle d'un compte. Les locataires n'ont pas de compte : ils utilisent des liens signés. */
enum UserRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::Manager => 'Gestionnaire délégué',
            self::Admin => 'Super-admin',
        };
    }
}
