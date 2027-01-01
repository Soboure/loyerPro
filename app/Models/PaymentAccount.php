<?php

namespace App\Models;

use App\Enums\PaymentProvider;
use App\Models\Concerns\BelongsToOwner;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Moyen d'encaissement d'un propriétaire. Les clés secrètes sont chiffrées avec APP_KEY. */
#[Fillable(['owner_id', 'provider', 'momo_number', 'api_key', 'public_key', 'sandbox', 'webhook_secret', 'is_default'])]
#[Hidden(['api_key', 'webhook_secret'])]
class PaymentAccount extends Model
{
    use BelongsToOwner, HasFactory;

    protected function casts(): array
    {
        return [
            'provider' => PaymentProvider::class,
            'api_key' => 'encrypted',
            'webhook_secret' => 'encrypted',
            'is_default' => 'boolean',
            'sandbox' => 'boolean',
        ];
    }
}
