{{--
    Bandeaux de l'application installable, pilotés par resources/js/pwa.js :
    - hors connexion (toutes les pages qui l'incluent) ;
    - invite d'installation discrète (Android : bouton « Installer » ; iPhone : explication) ;
    - fenêtre d'aide « Comment installer ».
--}}
<div data-pwa-offline hidden role="status"
    class="fixed inset-x-0 top-0 z-50 flex items-center justify-center gap-2 bg-late px-4 pb-2 pt-[calc(0.5rem+env(safe-area-inset-top))] text-sm font-semibold text-white shadow">
    <x-ui.icon name="wifi-off" /> Pas de connexion internet. Vos données sont en sécurité.
</div>

@if ($installable ?? true)
    {{-- Invite d'installation : n'apparaît que sur téléphone, hors app déjà installée, et se fait oublier 3 semaines si on la ferme. --}}
    <div data-pwa-banner hidden
        @class([
            'fixed inset-x-3 z-40 mx-auto max-w-md rounded-2xl bg-forest-900 p-4 text-white shadow-2xl ring-1 ring-white/10',
            // Au-dessus de la barre de navigation du bas dans l'application, en bas de l'écran ailleurs.
            'bottom-[calc(5.25rem+env(safe-area-inset-bottom))] lg:bottom-6' => $aboveNav ?? true,
            'bottom-[calc(1rem+env(safe-area-inset-bottom))]' => ! ($aboveNav ?? true),
        ])>
        <div class="flex items-start gap-3">
            <img src="/icons/{{ \App\Support\Theme::current() }}/icon-192.png" alt="" class="h-12 w-12 shrink-0 rounded-xl" width="48" height="48">
            <div class="min-w-0 flex-1">
                <p class="font-semibold">Installer {{ config('app.name') }}</p>
                <p data-pwa-banner-android class="mt-0.5 text-sm text-forest-100">Ouvrez vos loyers d'un seul geste, comme une application.</p>
                <p data-pwa-banner-ios hidden class="mt-0.5 text-sm text-forest-100">
                    Touchez <x-ui.icon name="share" class="inline h-5 w-5 align-text-bottom text-lime-300" /> <strong>Partager</strong>,
                    puis <x-ui.icon name="plus-square" class="inline h-5 w-5 align-text-bottom text-lime-300" /> <strong>Sur l'écran d'accueil</strong>.
                </p>
            </div>
            <button type="button" data-pwa-dismiss class="-mr-1 -mt-1 grid h-10 w-10 shrink-0 place-items-center rounded-full text-forest-200 hover:bg-white/10" aria-label="Fermer">
                <x-ui.icon name="x" />
            </button>
        </div>
        <div data-pwa-banner-android class="mt-3 flex gap-2">
            <button type="button" data-pwa-install class="flex min-h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-action px-4 text-base font-semibold text-on-action">
                <x-ui.icon name="download" /> Installer
            </button>
            <button type="button" data-pwa-dismiss class="min-h-12 rounded-xl px-4 text-sm font-semibold text-forest-100 hover:bg-white/10">Plus tard</button>
        </div>
    </div>

    {{-- Aide pas à pas, ouverte depuis le menu « Plus » quand le navigateur ne propose pas l'installation directe. --}}
    <dialog data-pwa-help class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-2xl bg-white p-0 text-gray-900 shadow-2xl backdrop:bg-forest-950/60">
        <div class="p-5">
            <div class="mb-4 flex items-center gap-3">
                <img src="/icons/{{ \App\Support\Theme::current() }}/icon-192.png" alt="" class="h-12 w-12 rounded-xl" width="48" height="48">
                <p class="text-lg font-semibold">Installer {{ config('app.name') }}</p>
            </div>
            <ol data-pwa-help-ios hidden class="space-y-3 text-base">
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-lime-100 font-bold text-forest-900">1</span> Touchez <x-ui.icon name="share" class="h-6 w-6 text-forest-700" /> <strong>Partager</strong></li>
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-lime-100 font-bold text-forest-900">2</span> <span>Choisissez <x-ui.icon name="plus-square" class="inline h-6 w-6 align-text-bottom text-forest-700" /> <strong>Sur l'écran d'accueil</strong></span></li>
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-lime-100 font-bold text-forest-900">3</span> Touchez <strong>Ajouter</strong></li>
            </ol>
            <ol data-pwa-help-android class="space-y-3 text-base">
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-lime-100 font-bold text-forest-900">1</span> Touchez le menu <x-ui.icon name="dots-vertical" class="h-6 w-6 text-forest-700" /> du navigateur</li>
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-lime-100 font-bold text-forest-900">2</span> <span>Choisissez <strong>Installer l'application</strong> ou <strong>Ajouter à l'écran d'accueil</strong></span></li>
                <li class="flex items-center gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-lime-100 font-bold text-forest-900">3</span> Confirmez</li>
            </ol>
            <p data-pwa-help-desktop hidden class="mt-4 rounded-xl bg-cream p-3 text-sm text-gray-700">Sur ordinateur : ouvrez plutôt ce site sur votre téléphone, ou cliquez sur l'icône d'installation à droite de la barre d'adresse.</p>
            <p class="mt-4 text-sm text-gray-500">L'icône {{ config('app.name') }} apparaît ensuite sur votre écran d'accueil.</p>
        </div>
        <form method="dialog" class="border-t border-gray-100 p-3">
            <button class="min-h-12 w-full rounded-xl bg-action text-base font-semibold text-on-action">J'ai compris</button>
        </form>
    </dialog>
@endif
