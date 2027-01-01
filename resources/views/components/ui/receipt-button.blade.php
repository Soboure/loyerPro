@props(['href', 'number' => null])

{{-- Bouton « Voir le reçu » (la quittance PDF) : même aspect partout, reconnaissable sans survol. Ouvre le PDF dans un nouvel onglet. --}}
<a href="{{ $href }}" target="_blank" rel="noopener" @if ($number) title="Reçu {{ $number }}" @endif
    {{ $attributes->merge(['class' => 'inline-flex min-h-11 items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-white px-4 py-2 text-sm font-semibold text-forest-800 shadow-sm ring-2 ring-forest-700 hover:bg-lime-50 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-lime-300']) }}>
    <x-ui.icon name="document" />
    <span>{{ $slot->isEmpty() ? 'Voir le reçu' : $slot }}</span>
</a>
