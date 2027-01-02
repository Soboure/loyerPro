@props(['text'])

{{-- Confirmation après une action : la page remonte pour qu'elle soit toujours vue. --}}
<div wire:key="notice-{{ md5($text.$slot) }}" x-init="$nextTick(() => $el.scrollIntoView({ block: 'center', behavior: 'smooth' }))"
    class="mb-4 rounded-xl bg-paid-soft px-4 py-3 text-forest-900 ring-1 ring-paid/40" role="status">
    <p class="flex items-center gap-2 text-base font-semibold"><x-ui.icon name="check" class="h-6 w-6 text-paid-dark" /> {{ $text }}</p>
    {{ $slot }}
</div>
