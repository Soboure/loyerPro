<?php

namespace App\Enums;

/** Canal d'envoi d'un message. */
enum NotificationChannel: string
{
    case Whatsapp = 'whatsapp';
    case Sms = 'sms';

    public function label(): string
    {
        return match ($this) {
            self::Whatsapp => 'WhatsApp',
            self::Sms => 'SMS',
        };
    }
}
