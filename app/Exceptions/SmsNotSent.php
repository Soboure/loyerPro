<?php

namespace App\Exceptions;

use RuntimeException;

/** Le fournisseur SMS a refusé le message ou n'a pas répondu. */
class SmsNotSent extends RuntimeException
{
    /** Texte affiché à l'utilisateur ; le détail technique reste dans les journaux. */
    public const USER_MESSAGE = 'Le SMS n\'est pas parti. Réessayez dans quelques minutes.';
}
