<?php

namespace App\Contracts;

use App\Services\Payments\CheckoutResult;
use App\Services\Payments\GatewayCredentials;
use App\Services\Payments\GatewayStatus;
use Illuminate\Http\Request;

/**
 * Une classe par fournisseur (FedaPay, KKiaPay…). Ajouter un fournisseur
 * ne touche pas le reste du code : il suffit d'une nouvelle implémentation.
 */
interface PaymentGateway
{
    /**
     * Crée une transaction chez le fournisseur.
     *
     * @param  array<string, mixed>  $metadata  ex. ['due_id' => 12]
     */
    public function createCheckout(GatewayCredentials $credentials, int $amount, string $description, string $returnUrl, array $metadata, ?string $customerPhone = null, ?string $customerName = null, ?string $customerEmail = null): CheckoutResult;

    /** Relit le statut chez le fournisseur : on ne valide JAMAIS sur la seule foi du webhook. */
    public function fetchStatus(GatewayCredentials $credentials, string $reference): GatewayStatus;

    /** Vérifie la signature du webhook. */
    public function verifyWebhook(GatewayCredentials $credentials, Request $request): bool;

    /** Extrait la référence de transaction du corps du webhook. */
    public function webhookReference(GatewayCredentials $credentials, Request $request): ?string;
}
