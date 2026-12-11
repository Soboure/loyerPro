<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased">
    <header class="border-b border-gray-200 bg-white">
        <nav class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3 text-sm">
            <a href="{{ route('dashboard') }}" wire:navigate class="text-lg font-bold text-emerald-700">LoyerPro</a>
            <a href="{{ route('dashboard') }}" wire:navigate class="{{ request()->routeIs('dashboard') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">Tableau de bord</a>
            <a href="{{ route('properties.index') }}" wire:navigate class="{{ request()->routeIs('properties.*') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">Biens</a>
            <a href="{{ route('tenants.index') }}" wire:navigate class="{{ request()->routeIs('tenants.*') || request()->routeIs('leases.*') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">Locataires</a>
            <a href="{{ route('exports') }}" wire:navigate class="{{ request()->routeIs('exports*') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">Exports</a>
            @if (auth()->user()?->isOwner())
                <a href="{{ route('settings.payments') }}" wire:navigate class="{{ request()->routeIs('settings.payments') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">Encaissement</a>
                <a href="{{ route('settings.managers') }}" wire:navigate class="{{ request()->routeIs('settings.managers') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">Gestionnaires</a>
                <a href="{{ route('billing') }}" wire:navigate class="{{ request()->routeIs('billing') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">Abonnement</a>
            @endif
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('admin') }}" wire:navigate class="{{ request()->routeIs('admin*') ? 'font-semibold text-gray-900' : 'text-gray-600 hover:text-gray-900' }}">🛠️ Admin</a>
            @endif
            <div class="ml-auto flex items-center gap-3">
                <span class="hidden text-gray-500 sm:inline">{{ auth()->user()?->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-gray-600 hover:text-gray-900">Déconnexion</button>
                </form>
            </div>
        </nav>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-6">
        @if (session('status'))
            <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
