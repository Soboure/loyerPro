<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ \App\Support\Theme::current() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    {{-- Page de paiement du locataire : pas d'invite à installer l'app du propriétaire. --}}
    @include('layouts.partials.pwa-head', ['bar' => 'background', 'installable' => ! request()->routeIs('pay.*')])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-cream text-gray-900 antialiased">
    @if (config('services.sms.driver') === 'screen')
        <div class="bg-amber-400 px-4 py-1 text-center text-xs font-semibold text-amber-950">Serveur de test : SMS et paiements simulés</div>
    @endif
    <div class="px-safe mx-auto flex min-h-dvh max-w-md flex-col justify-center pb-[calc(2.5rem+env(safe-area-inset-bottom))] pt-[calc(2.5rem+env(safe-area-inset-top))]">
        <a href="{{ route('home') }}" class="mb-6 text-center text-2xl font-bold text-forest-800">Loyer<span class="ml-0.5 rounded-md bg-lime-300 px-1.5 text-forest-900">Pro</span></a>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:p-6">
            {{ $slot }}
        </div>
    </div>
    {{-- Connexion et inscription : on propose aussi d'installer l'app (pas sur la page de paiement du locataire). --}}
    @include('layouts.partials.pwa-ui', ['installable' => ! request()->routeIs('pay.*'), 'aboveNav' => false])
    @livewireScripts
</body>
</html>
