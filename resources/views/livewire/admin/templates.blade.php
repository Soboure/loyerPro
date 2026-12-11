<div class="space-y-6">
    <a href="{{ route('admin') }}" wire:navigate class="text-sm text-gray-500 hover:underline">← Back-office</a>
    <h1 class="text-2xl font-semibold">💬 Modèles WhatsApp</h1>
    <p class="text-sm text-gray-600">
        À créer à l'identique dans le WhatsApp Manager de Meta : catégorie <strong>Utility</strong>, langue <strong>Français (fr)</strong>.
        Envoi actuel : <strong>{{ $driver === 'cloud' ? 'WhatsApp Cloud API' : 'journal local (storage/logs/laravel.log)' }}</strong>.
        Les textes se modifient dans <code>config/whatsapp.php</code>.
    </p>
    <div class="space-y-3">
        @foreach ($templates as $t)
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold">{{ $t['label'] }}</p>
                    <code class="rounded bg-gray-100 px-2 py-1 text-xs">{{ $t['name'] }}</code>
                </div>
                @if (! empty($t['document']))<p class="mt-1 text-xs text-gray-500">En-tête : document (PDF de la quittance)</p>@endif
                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $t['body'] }}</p>
            </div>
        @endforeach
    </div>
</div>
