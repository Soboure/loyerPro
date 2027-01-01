{{-- Lien à transmettre : bouton Copier + envoi par WhatsApp depuis le téléphone de l'utilisateur. --}}
@props(['link', 'phone', 'text'])

<div class="flex flex-wrap gap-2" x-data="{ copied: false }">
    <input readonly value="{{ $link }}" class="min-h-11 w-full min-w-0 grow rounded-lg sm:w-auto border border-gray-300 bg-cream px-3 py-2 text-xs text-gray-600" x-ref="link">
    <button type="button" x-on:click="navigator.clipboard.writeText($refs.link.value); copied = true; setTimeout(() => copied = false, 2000)"
        class="min-h-11 flex-1 rounded-lg bg-white px-3 py-2 text-sm font-semibold ring-1 ring-gray-300 sm:flex-none" x-text="copied ? 'Copié ✔' : 'Copier'">Copier</button>
    <a href="https://wa.me/{{ ltrim($phone, '+') }}?text={{ rawurlencode($text) }}" target="_blank"
        class="inline-flex min-h-11 flex-[2] items-center justify-center gap-1 rounded-lg bg-forest-600 px-3 py-2 text-sm font-semibold text-white sm:flex-none"><x-ui.icon name="chat" /> Envoyer sur WhatsApp</a>
</div>
