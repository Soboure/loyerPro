@php
    $user = auth()->user();
    // Menu principal : sur téléphone, les 3 premiers sont dans la barre du bas, le reste dans « Plus ».
    $main = [
        ['route' => 'dashboard', 'active' => ['dashboard'], 'icon' => 'home-key', 'label' => 'Accueil', 'long' => 'Tableau de bord'],
        ['route' => 'properties.index', 'active' => ['properties.*'], 'icon' => 'building', 'label' => 'Biens', 'long' => 'Biens'],
        ['route' => 'tenants.index', 'active' => ['tenants.*', 'leases.*'], 'icon' => 'users', 'label' => 'Locataires', 'long' => 'Locataires'],
    ];
    $more = [['route' => 'exports', 'active' => ['exports*'], 'icon' => 'chart', 'label' => 'Exports']];
    if ($user?->isOwner()) {
        $more[] = ['route' => 'settings.payments', 'active' => ['settings.payments'], 'icon' => 'phone', 'label' => 'Encaissement'];
        $more[] = ['route' => 'settings.managers', 'active' => ['settings.managers'], 'icon' => 'users', 'label' => 'Gestionnaires'];
        $more[] = ['route' => 'billing', 'active' => ['billing'], 'icon' => 'star', 'label' => 'Abonnement'];
    }
    if ($user?->isAdmin()) {
        $more[] = ['route' => 'admin', 'active' => ['admin*'], 'icon' => 'shield', 'label' => 'Admin', 'long' => '🛠️ Admin'];
    }
    $isActive = fn (array $item) => request()->routeIs(...$item['active']);
    $moreActive = collect($more)->contains($isActive);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ \App\Support\Theme::current() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @include('layouts.partials.pwa-head', ['bar' => 'header'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-cream text-gray-900 antialiased">
    <header class="bg-forest-800 pt-safe text-white shadow-sm">
        @if (config('services.sms.driver') === 'screen')
            <div class="bg-amber-400 px-4 py-1 text-center text-xs font-semibold text-amber-950">Serveur de test : SMS et paiements simulés</div>
        @endif
        <nav class="px-safe mx-auto flex max-w-5xl items-center gap-x-5 py-3 text-sm" aria-label="Menu principal">
            <a href="{{ route('dashboard') }}" wire:navigate class="py-1 text-xl font-bold text-white">Loyer<span class="text-lime-300">Pro</span></a>

            {{-- Ordinateur et tablette : menu complet en haut. --}}
            @foreach (array_merge($main, $more) as $item)
                <a href="{{ route($item['route']) }}" wire:navigate @class([
                    'hidden lg:inline',
                    'font-semibold text-lime-300 underline decoration-2 underline-offset-8' => $isActive($item),
                    'text-forest-100 hover:text-lime-200' => ! $isActive($item),
                ])>{{ $item['long'] ?? $item['label'] }}</a>
            @endforeach

            <div class="ml-auto flex items-center gap-3">
                <span class="max-w-[12rem] truncate text-forest-200">{{ $user?->name }}</span>
                <form method="POST" action="{{ route('logout') }}" class="hidden lg:block">
                    @csrf
                    <button class="text-forest-100 hover:text-lime-200">Déconnexion</button>
                </form>
            </div>
        </nav>
    </header>

    <main class="px-safe pb-nav mx-auto max-w-5xl pt-5 lg:pb-10 lg:pt-6">
        @if (session('status'))
            <div class="mb-4 rounded-lg bg-lime-100 px-4 py-3 text-sm text-forest-800">{{ session('status') }}</div>
        @endif
        {{ $slot }}
    </main>

    {{-- Téléphone : barre de navigation en bas, à portée du pouce. --}}
    <nav x-data="{ more: false }" x-on:keydown.escape.window="more = false" class="lg:hidden" aria-label="Menu du téléphone">
        <div x-cloak x-show="more" x-transition.opacity x-on:click="more = false" class="fixed inset-0 z-40 bg-forest-950/50"></div>

        <div x-cloak x-show="more" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-full" x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="translate-y-full"
            class="pb-nav fixed inset-x-0 bottom-0 z-40 rounded-t-3xl bg-white px-4 pt-3 shadow-2xl">
            <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-gray-300"></div>
            <div class="grid grid-cols-3 gap-2">
                @foreach ($more as $item)
                    <a href="{{ route($item['route']) }}" wire:navigate x-on:click="more = false" @class([
                        'flex min-h-24 flex-col items-center justify-center gap-2 rounded-2xl p-2 text-center text-sm font-semibold',
                        'bg-lime-100 text-forest-900' => $isActive($item),
                        'bg-cream text-forest-800 active:bg-cream-dark' => ! $isActive($item),
                    ])>
                        <x-ui.icon :name="$item['icon']" class="h-7 w-7" />{{ $item['label'] }}
                    </a>
                @endforeach
                <button type="button" data-pwa-install-menu hidden x-on:click="more = false"
                    class="flex min-h-24 flex-col items-center justify-center gap-2 rounded-2xl bg-cream p-2 text-center text-sm font-semibold text-forest-800 active:bg-cream-dark">
                    <x-ui.icon name="download" class="h-7 w-7" />Installer l'app
                </button>
                <form method="POST" action="{{ route('logout') }}" class="contents">
                    @csrf
                    <button class="flex min-h-24 flex-col items-center justify-center gap-2 rounded-2xl bg-late-soft p-2 text-center text-sm font-semibold text-late-dark active:bg-late/20">
                        <x-ui.icon name="door-out" class="h-7 w-7" />Déconnexion
                    </button>
                </form>
            </div>
        </div>

        <div class="pb-safe px-safe fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white/95 backdrop-blur">
            <div class="grid grid-cols-4">
                @foreach ($main as $item)
                    <a href="{{ route($item['route']) }}" wire:navigate @if ($isActive($item)) aria-current="page" @endif
                        class="group flex min-h-16 flex-col items-center justify-center gap-1 text-xs font-semibold {{ $isActive($item) ? 'text-forest-900' : 'text-gray-500' }}">
                        <span @class(['grid h-8 w-14 place-items-center rounded-full transition', 'bg-lime-200' => $isActive($item), 'group-active:bg-gray-100' => ! $isActive($item)])>
                            <x-ui.icon :name="$item['icon']" class="h-6 w-6" />
                        </span>
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <button type="button" x-on:click="more = ! more" x-bind:aria-expanded="more"
                    class="group flex min-h-16 flex-col items-center justify-center gap-1 text-xs font-semibold {{ $moreActive ? 'text-forest-900' : 'text-gray-500' }}">
                    <span @class(['grid h-8 w-14 place-items-center rounded-full transition', 'bg-lime-200' => $moreActive, 'group-active:bg-gray-100' => ! $moreActive])>
                        <x-ui.icon name="menu" class="h-6 w-6" />
                    </span>
                    Plus
                </button>
            </div>
        </div>
    </nav>

    @include('layouts.partials.pwa-ui')
    @livewireScripts
</body>
</html>
