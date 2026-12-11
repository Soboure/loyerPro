<?php

namespace App\Contracts;

/**
 * Envoi d'un modèle WhatsApp validé par Meta. Une classe par driver (log, cloud).
 */
interface WhatsAppSender
{
    /**
     * @param  string  $phone  Numéro E.164 (ex. +2290197000000)
     * @param  list<string>  $params  Variables {{1}}, {{2}}… du modèle, dans l'ordre
     * @param  array{link:string, filename:string}|null  $document  Pièce jointe PDF (en-tête du modèle)
     * @return string Identifiant du message chez le fournisseur
     */
    public function sendTemplate(string $phone, string $template, array $params, ?array $document = null): string;
}
