@php
    $user = auth()->user();
    // Menu principal, même ordre et mêmes mots sur téléphone (barre du bas) et sur ordinateur (en haut).
    // « Encaisser », l'action la plus fréquente, est au centre et mise en valeur.
    $main = [
        ['route' => 'dashboard', 'active' => ['dashboard'], 'icon' => 'home-key', 'label' => 'Accueil'],
        ['route' => 'properties.index', 'active' => ['properties.*'], 'icon' => 'building', 'label' => 'Biens'],
        ['route' => 'collect', 'active' => ['collect'], 'icon' => 'cash', 'label' => 'Encaisser', 'strong' => true],
        ['route' => 'tenants.index', 'active' => ['tenants.*', 'leases.*'], 'icon' => 'users', 'label' => 'Locataires'],
    ];
    if (! $user?->canCollect()) {
        unset($main[2]);
    }
    // Le reste (réglages, rapports) : « Plus » sur téléphone, menu du compte sur ordinateur.
    $more = [['route' => 'exports', 'active' => ['exports*'], 'icon' => 'chart', 'label' => 'Rapports']];
    if ($user?->isOwner()) {
        $more[] = ['route' => 'settings.payments', 'active' => ['settings.payments'], 'icon' => 'phone', 'label' => 'Moyens de paiement'];
        $more[] = ['route' => 'settings.managers', 'active' => ['settings.managers'], 'icon' => 'user-plus', 'label' => 'Gestionnaires'];
        $more[] = ['route' => 'billing', 'active' => ['billing'], 'icon' => 'star', 'label' => 'Abonnement'];
    }
    if ($user?->isAdmin()) {
        $more[] = ['route' => 'admin', 'active' => ['admin*'], 'icon' => 'shield', 'label' => 'Admin'];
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
            @foreach ($main as $item)
                <a href="{{ route($item['route']) }}" wire:navigate @if ($isActive($item)) aria-current="page" @endif @class([
                    'hidden min-h-11 items-center gap-2 lg:inline-flex',
                    'rounded-xl bg-action px-4 font-semibold text-on-action hover:bg-action-hover' => $item['strong'] ?? false,
                    'font-semibold text-lime-300 underline decoration-2 underline-offset-8' => $isActive($item) && empty($item['strong']),
                    'text-forest-100 hover:text-lime-200' => ! $isActive($item) && empty($item['strong']),
                ])><x-ui.icon :name="$item['icon']" /> {{ $item['label'] }}</a>
            @endforeach

            <span class="ml-auto max-w-[12rem] truncate text-forest-200 lg:hidden">{{ $user?->name }}</span>
            <div x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false" class="relative ml-auto hidden lg:block">
                <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" @class(['inline-flex min-h-11 items-center gap-2 rounded-xl px-3 hover:bg-white/10', 'font-semibold text-lime-300' => $moreActive])>
                    <span class="max-w-[12rem] truncate">{{ $user?->name }}</span> <x-ui.icon name="chevron-down" class="h-4 w-4" />
                </button>
                <div x-cloak x-show="open" x-transition.opacity.duration.150ms class="absolute right-0 top-full z-40 mt-2 w-64 rounded-2xl bg-white p-2 text-gray-800 shadow-2xl ring-1 ring-gray-200">
                    @foreach ($more as $item)
                        <x-ui.menu-item :href="route($item['route'])" :icon="$item['icon']" :class="$isActive($item) ? 'bg-lime-100' : ''">{{ $item['label'] }}</x-ui.menu-item>
                    @endforeach
                    <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-gray-100 pt-1">
                        @csrf
                        <x-ui.menu-item type="submit" icon="door-out" danger>Déconnexion</x-ui.menu-item>
                    </form>
                </div>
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
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-4 border-t border-gray-100 pt-3">
                @csrf
                <button class="flex min-h-12 w-full items-center justify-center gap-2 rounded-2xl text-base font-semibold text-late-dark active:bg-late-soft">
                    <x-ui.icon name="door-out" /> Déconnexion
                </button>
            </form>
        </div>

        <div class="pb-safe px-safe fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white/95 backdrop-blur">
            <div class="grid auto-cols-fr grid-flow-col">
                @foreach ($main as $item)
                    <a href="{{ route($item['route']) }}" wire:navigate @if ($isActive($item)) aria-current="page" @endif
                        class="group flex min-h-16 flex-col items-center justify-center gap-1 text-xs font-semibold {{ $isActive($item) ? 'text-forest-900' : 'text-gray-500' }}">
                        <span @class([
                            'grid place-items-center rounded-full transition',
                            '-mt-6 h-14 w-14 bg-action text-on-action shadow-lg ring-4 ring-white' => $item['strong'] ?? false,
                            'h-8 w-14' => empty($item['strong']),
                            'bg-lime-200' => $isActive($item) && empty($item['strong']),
                            'group-active:bg-gray-100' => ! $isActive($item) && empty($item['strong']),
                        ])>
                            <x-ui.icon :name="$item['icon']" @class(['h-7 w-7' => $item['strong'] ?? false, 'h-6 w-6' => empty($item['strong'])]) />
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
