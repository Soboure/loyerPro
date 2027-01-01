<?php

namespace App\Livewire\Concerns;

use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Cookie;

/** Liste « Pays » à côté du numéro de téléphone ; le choix est gardé un an sur l'appareil. */
trait ChoosesPhoneCountry
{
    public string $country = PhoneNumber::DEFAULT_COUNTRY;

    public function mountChoosesPhoneCountry(): void
    {
        $saved = request()->cookie('pays');
        if (is_string($saved) && array_key_exists($saved, PhoneNumber::countryOptions())) {
            $this->country = $saved;
        }
    }

    protected function normalizedInput(): ?string
    {
        $phone = PhoneNumber::normalize($this->phone, $this->country);
        if ($phone) {
            Cookie::queue('pays', $this->country, 60 * 24 * 365);
        }

        return $phone;
    }
}
