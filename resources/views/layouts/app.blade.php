<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ \App\Support\Theme::current() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-cream text-gray-900 antialiased">
    @if (config('services.sms.driver') === 'screen')
        <div class="bg-amber-400 px-4 py-1 text-center text-xs font-semibold text-amber-950">Serveur de test : SMS et paiements simulés</div>
    @endif
    <header class="bg-forest-800 text-white shadow-sm">
        <nav class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 text-sm">
            <a href="{{ route('dashboard') }}" wire:navigate class="text-lg font-bold text-white">Loyer<span class="text-lime-300">Pro</span></a>
            <a href="{{ route('dashboard') }}" wire:navigate class="{{ request()->routeIs('dashboard') ? 'font-semibold text-lime-300 underline decoration-2 underline-offset-8' : 'text-forest-100 hover:text-lime-200' }}">Tableau de bord</a>
            <a href="{{ route('properties.index') }}" wire:navigate class="{{ request()->routeIs('properties.*') ? 'font-semibold text-lime-300 underline decoration-2 underline-offset-8' : 'text-forest-100 hover:text-lime-200' }}">Biens</a>
            <a href="{{ route('tenants.index') }}" wire:navigate class="{{ request()->routeIs('tenants.*') || request()->routeIs('leases.*') ? 'font-semibold text-lime-300 underline decoration-2 underline-offset-8' : 'text-forest-100 hover:text-lime-200' }}">Locataires</a>
            <a href="{{ route('exports') }}" wire:navigate class="{{ request()->routeIs('exports*') ? 'font-semibold text-lime-300 underline decoration-2 underline-offset-8' : 'text-forest-100 hover:text-lime-200' }}">Exports</a>
            @if (auth()->user()?->isOwner())
                <a href="{{ route('settings.payments') }}" wire:navigate class="{{ request()->routeIs('settings.payments') ? 'font-semibold text-lime-300 underline decoration-2 underline-offset-8' : 'text-forest-100 hover:text-lime-200' }}">Encaissement</a>
                <a href="{{ route('settings.managers') }}" wire:navigate class="{{ request()->routeIs('settings.managers') ? 'font-semibold text-lime-300 underline decoration-2 underline-offset-8' : 'text-forest-100 hover:text-lime-200' }}">Gestionnaires</a>
                <a href="{{ route('billing') }}" wire:navigate class="{{ request()->routeIs('billing') ? 'font-semibold text-lime-300 underline decoration-2 underline-offset-8' : 'text-forest-100 hover:text-lime-200' }}">Abonnement</a>
            @endif
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('admin') }}" wire:navigate class="{{ request()->routeIs('admin*') ? 'font-semibold text-lime-300 underline decoration-2 underline-offset-8' : 'text-forest-100 hover:text-lime-200' }}">🛠️ Admin</a>
            @endif
            <div class="ml-auto flex items-center gap-3">
                <span class="hidden text-forest-200 sm:inline">{{ auth()->user()?->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-forest-100 hover:text-lime-200">Déconnexion</button>
                </form>
            </div>
        </nav>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-6">
        @if (session('status'))
            <div class="mb-4 rounded-lg bg-lime-100 px-4 py-3 text-sm text-forest-800">{{ session('status') }}</div>
        @endif
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
