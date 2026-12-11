<?php

namespace App\Livewire\Admin;

use App\Enums\NotificationKind;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Modèles WhatsApp à soumettre à Meta (catégorie « utility », langue « fr »). */
#[Title('Modèles WhatsApp')]
class Templates extends Component
{
    public function render()
    {
        return view('livewire.admin.templates', [
            'templates' => collect(config('whatsapp.templates'))->map(fn ($t, $kind) => $t + ['label' => NotificationKind::from($kind)->label()]),
            'driver' => config('whatsapp.driver'),
        ]);
    }
}
