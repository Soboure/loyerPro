<?php

namespace App\Services\Payments;

/** État d'un paiement relu chez le fournisseur, ramené à trois valeurs communes. */
final class GatewayStatus
{
    public const APPROVED = 'approved';

    public const PENDING = 'pending';

    public const DECLINED = 'declined';

    public function __construct(
        public readonly string $status,
        public readonly int $amount,
    ) {}

    public function approved(): bool
    {
        return $this->status === self::APPROVED;
    }
}
