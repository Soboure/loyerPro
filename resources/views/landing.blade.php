@php
    $fcfa = fn (int $n) => number_format($n, 0, ',', ' ');
    $ess = $pricing['essentiel'];
    $pro = $pricing['pro'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ \App\Support\Theme::current() }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} · Vos loyers encaissés par Mobile Money, quittances et rappels WhatsApp</title>
    <meta name="description" content="Encaissez vos loyers par Mobile Money, envoyez les quittances et les rappels WhatsApp automatiquement. Gratuit jusqu'à {{ $freeUnits }} logements. Idéal pour les propriétaires au Bénin et dans la diaspora.">
    <meta name="theme-color" content="{{ \App\Support\Theme::color('dark') }}">
    <meta property="og:title" content="LoyerPro · Vos loyers, sans courir après">
    <meta property="og:description" content="Mobile Money, quittances PDF et rappels WhatsApp automatiques. Même depuis l'étranger.">
    <meta property="og:type" content="website">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-cream text-forest-950 antialiased">
    @if (config('services.sms.driver') === 'screen')
        <div class="bg-amber-400 px-4 py-1 text-center text-xs font-semibold text-amber-950">Serveur de test : SMS et paiements simulés</div>
    @endif

    {{-- En-tête --}}
    <header class="sticky top-0 z-30 border-b border-forest-900/5 bg-cream/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('home') }}" class="text-2xl font-extrabold tracking-tight text-forest-800">Loyer<span class="ml-0.5 rounded-md bg-lime-300 px-1.5 text-forest-900">Pro</span></a>
            <nav class="hidden items-center gap-7 text-sm font-semibold text-forest-800 md:flex">
                <a href="#comment" class="hover:text-forest-600">Comment ça marche</a>
                <a href="#fonctions" class="hover:text-forest-600">Fonctions</a>
                <a href="#diaspora" class="hover:text-forest-600">Diaspora</a>
                <a href="#tarifs" class="hover:text-forest-600">Tarifs</a>
            </nav>
            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="rounded-xl px-3 py-2.5 text-sm font-bold text-forest-800 hover:bg-forest-50">Connexion</a>
                <a href="{{ route('register') }}" class="hidden rounded-xl bg-action px-4 py-2.5 text-sm font-bold text-on-action shadow-sm hover:bg-action-hover sm:inline-flex">Créer mon compte</a>
            </div>
        </div>
    </header>

    <main>
        {{-- Héros --}}
        <section class="relative overflow-hidden">
            <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-lime-200/60 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-24 h-80 w-80 rounded-full bg-forest-100 blur-3xl"></div>

            <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 pb-16 pt-10 md:grid-cols-2 md:pb-24 md:pt-16">
                <div>
                    <p class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs font-bold text-forest-700 shadow-sm ring-1 ring-forest-900/10">
                        <span class="h-2 w-2 rounded-full bg-lime-400"></span> Pour les propriétaires au Bénin et à l'étranger
                    </p>
                    <h1 class="mt-5 text-4xl font-extrabold leading-[1.05] tracking-tight text-forest-900 sm:text-5xl lg:text-6xl">
                        Vos loyers arrivent.<br>
                        <span class="relative whitespace-nowrap">
                            <span class="relative z-10">Sans courir après.</span>
                            <span class="absolute inset-x-0 bottom-1 -z-0 h-3 rounded bg-lime-300 sm:h-4"></span>
                        </span>
                    </h1>
                    <p class="mt-5 max-w-lg text-lg leading-relaxed text-forest-800/80">
                        Le locataire paie par <strong class="text-forest-900">Mobile Money</strong>. Vous recevez l'argent directement.
                        La quittance et les rappels partent tout seuls sur <strong class="text-forest-900">WhatsApp</strong>.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap [&>a]:whitespace-nowrap">
                        <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-lime-300 px-6 py-4 text-lg font-extrabold text-forest-900 shadow-lg shadow-lime-300/40 ring-1 ring-lime-400 transition hover:bg-lime-200 focus-visible:outline-none focus-visible:ring-4">
                            <x-ui.icon name="user-plus" class="h-6 w-6" /> Commencer gratuitement
                        </a>
                        <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white px-6 py-4 text-lg font-bold text-forest-800 ring-1 ring-forest-900/10 hover:bg-forest-50">
                            <x-ui.icon name="door-out" class="h-6 w-6 rotate-180" /> J'ai déjà un compte
                        </a>
                    </div>

                    <ul class="mt-6 flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-forest-700">
                        <li class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-4 w-4 text-lime-500" /> Gratuit jusqu'à {{ $freeUnits }} logements</li>
                        <li class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-4 w-4 text-lime-500" /> Sans carte bancaire</li>
                        <li class="flex items-center gap-1.5"><x-ui.icon name="check" class="h-4 w-4 text-lime-500" /> Prêt en 5 minutes</li>
                    </ul>
                </div>

                {{-- Maquette téléphone --}}
                <div class="relative mx-auto w-full max-w-sm">
                    <div class="relative rounded-[2.5rem] bg-forest-950 p-3 shadow-2xl shadow-forest-900/30">
                        <div class="overflow-hidden rounded-[2rem] bg-cream">
                            <div class="flex items-center justify-between bg-forest-800 px-5 pb-4 pt-6 text-white">
                                <span class="text-base font-bold">Loyer<span class="text-lime-300">Pro</span></span>
                                <span class="text-xs text-forest-100">Décembre</span>
                            </div>
                            <div class="space-y-3 p-4">
                                <div class="rounded-2xl bg-forest-700 p-4 text-white">
                                    <p class="text-xs font-semibold text-forest-100">Encaissé ce mois</p>
                                    <p class="mt-1 text-3xl font-extrabold">485 000 <span class="text-base font-bold text-lime-300">F</span></p>
                                    <div class="mt-3 h-2 rounded-full bg-forest-900/60"><div class="h-2 w-4/5 rounded-full bg-lime-300"></div></div>
                                    <p class="mt-1.5 text-xs text-forest-100">8 loyers payés sur 10</p>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="rounded-2xl bg-white p-3 ring-1 ring-forest-900/5">
                                        <x-ui.icon name="check" class="h-5 w-5 text-forest-600" />
                                        <p class="mt-1 text-xl font-extrabold">8</p>
                                        <p class="text-xs text-forest-700">Payés</p>
                                    </div>
                                    <div class="rounded-2xl bg-white p-3 ring-1 ring-red-200">
                                        <x-ui.icon name="clock" class="h-5 w-5 text-red-500" />
                                        <p class="mt-1 text-xl font-extrabold text-late">2</p>
                                        <p class="text-xs text-forest-700">En retard</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-forest-900/5">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-lime-200 text-forest-800"><x-ui.icon name="cash" /></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-bold">Koffi A. · Appart. 2</p>
                                        <p class="text-xs text-forest-600">Mobile Money · à l'instant</p>
                                    </div>
                                    <span class="text-sm font-extrabold text-forest-700">+60 000</span>
                                </div>
                                <div class="flex items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-forest-900/5">
                                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-forest-100 text-forest-800"><x-ui.icon name="document" /></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-bold">Quittance envoyée</p>
                                        <p class="text-xs text-forest-600">WhatsApp · automatique</p>
                                    </div>
                                    <x-ui.icon name="check" class="h-5 w-5 text-lime-500" />
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Bulle WhatsApp --}}
                    <div class="absolute -left-6 -top-8 hidden w-56 rotate-[-4deg] rounded-2xl rounded-tl-sm bg-white p-3 text-xs shadow-xl ring-1 ring-forest-900/10 sm:block md:-left-20">
                        <p class="flex items-center gap-1.5 font-bold text-forest-700"><x-ui.icon name="chat" class="h-4 w-4" /> Rappel de loyer</p>
                        <p class="mt-1 leading-snug text-forest-900">Bonjour Awa, votre loyer de <strong class="whitespace-nowrap">75 000 F</strong> est à payer le 5. Payez ici en 1 clic.</p>
                    </div>
                    <div class="absolute -bottom-5 -right-2 rounded-2xl bg-lime-300 px-4 py-2.5 text-sm font-extrabold text-forest-900 shadow-lg md:-right-8">
                        0 % de commission sur vos loyers
                    </div>
                </div>
            </div>
        </section>

        {{-- Bandeau moyens de paiement --}}
        <section class="border-y border-forest-900/5 bg-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-center gap-x-8 gap-y-3 px-4 py-5 text-sm font-bold text-forest-700">
                <span class="text-forest-500">Paiements acceptés :</span>
                <span>MTN Mobile Money</span>
                <span>Moov Money</span>
                <span>Espèces</span>
                <span class="text-forest-500">via FedaPay ou KKiaPay</span>
            </div>
        </section>

        {{-- Comment ça marche --}}
        <section id="comment" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-20">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-sm font-extrabold uppercase tracking-widest text-forest-500">Simple comme 1, 2, 3</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-forest-900 sm:text-4xl">Comment ça marche ?</h2>
            </div>
            <ol class="mt-12 grid gap-6 md:grid-cols-3">
                @foreach ([
                    ['home-key', 'Ajoutez vos logements', 'Vos maisons, vos locataires, le montant du loyer. C\'est tout.'],
                    ['bell', 'Le locataire est prévenu', 'Il reçoit un rappel WhatsApp avec un lien. Il paie par Mobile Money, sans créer de compte.'],
                    ['cash', 'Vous êtes payé', 'L\'argent arrive sur votre compte. La quittance part toute seule. Vous voyez tout sur votre téléphone.'],
                ] as $i => [$icon, $title, $text])
                    <li class="relative rounded-3xl bg-white p-7 shadow-sm ring-1 ring-forest-900/5">
                        <span class="absolute right-6 top-5 text-6xl font-extrabold text-forest-50">{{ $i + 1 }}</span>
                        <span class="relative flex h-14 w-14 items-center justify-center rounded-2xl bg-forest-700 text-lime-300">
                            <x-ui.icon :name="$icon" class="h-7 w-7" />
                        </span>
                        <h3 class="relative mt-5 text-xl font-extrabold text-forest-900">{{ $title }}</h3>
                        <p class="relative mt-2 leading-relaxed text-forest-800/75">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Fonctions --}}
        <section id="fonctions" class="scroll-mt-20 bg-cream-dark/70 py-20">
            <div class="mx-auto max-w-6xl px-4">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-extrabold uppercase tracking-widest text-forest-500">Tout est inclus</p>
                    <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-forest-900 sm:text-4xl">Fini le cahier et les relances au téléphone</h2>
                </div>

                <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {{-- Rappels : carte mise en avant --}}
                    <div class="rounded-3xl bg-forest-800 p-7 text-white shadow-lg sm:col-span-2 lg:col-span-1 lg:row-span-3">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-lime-300 text-forest-900"><x-ui.icon name="chat" class="h-6 w-6" /></span>
                        <h3 class="mt-5 text-2xl font-extrabold">Rappels WhatsApp automatiques</h3>
                        <p class="mt-2 text-forest-100">Plus besoin d'appeler. LoyerPro relance poliment à votre place.</p>
                        <ol class="mt-6 space-y-3">
                            @foreach ([['J-3', '3 jours avant', 'Petit rappel'], ['J', 'Le jour J', 'Lien de paiement'], ['J+3', '3 jours après', 'Relance'], ['J+7', '7 jours après', 'Dernière relance']] as [$tag, $when, $what])
                                <li class="flex items-center gap-3 rounded-2xl bg-forest-900/50 p-3">
                                    <span class="w-14 rounded-lg bg-lime-300 py-1 text-center text-sm font-extrabold text-forest-900">{{ $tag }}</span>
                                    <span class="text-sm"><strong>{{ $when }}</strong> · <span class="text-forest-100">{{ $what }}</span></span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    @foreach ([
                        ['cash', 'Mobile Money direct', 'L\'argent va sur VOTRE compte MoMo ou marchand. Jamais chez nous.'],
                        ['document', 'Quittances automatiques', 'Une quittance PDF propre après chaque paiement, envoyée au locataire.'],
                        ['link', 'Lien de paiement', 'Le locataire paie en 1 clic depuis WhatsApp. Pas d\'appli, pas de compte.'],
                        ['chart', 'Impayés en un coup d\'œil', 'Qui a payé, qui est en retard, combien il reste. Tout de suite.'],
                        ['download', 'Exports Excel et PDF', 'Votre historique pour la comptabilité, les impôts ou la famille.'],
                        ['users', 'Gestionnaire délégué', 'Un proche ou un agent encaisse le cash pour vous. Vous gardez le contrôle.'],
                    ] as [$icon, $title, $text])
                        <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-forest-900/5">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-lime-200 text-forest-800"><x-ui.icon :name="$icon" class="h-6 w-6" /></span>
                            <h3 class="mt-4 text-lg font-extrabold text-forest-900">{{ $title }}</h3>
                            <p class="mt-1.5 leading-relaxed text-forest-800/75">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Diaspora --}}
        <section id="diaspora" class="scroll-mt-20 bg-forest-900 py-20 text-white">
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 md:grid-cols-2">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-forest-800 px-3 py-1.5 text-xs font-bold text-lime-300"><x-ui.icon name="globe" class="h-4 w-4" /> Paris, Montréal, Bruxelles, Abidjan…</span>
                    <h2 class="mt-5 text-3xl font-extrabold tracking-tight sm:text-4xl">Vous vivez loin ?<br><span class="text-lime-300">Gérez comme si vous étiez là.</span></h2>
                    <p class="mt-5 text-lg leading-relaxed text-forest-100">
                        Plus besoin d'attendre qu'un cousin passe chercher le loyer. Vous voyez chaque paiement en direct,
                        et l'argent arrive directement sur votre compte.
                    </p>
                    <a href="{{ route('register') }}" class="mt-8 inline-flex items-center gap-2 rounded-2xl bg-lime-300 px-6 py-4 text-lg font-extrabold text-forest-900 hover:bg-lime-200">
                        Essayer maintenant <x-ui.icon name="arrow-right" class="h-5 w-5" />
                    </a>
                </div>
                <ul class="grid gap-4">
                    @foreach ([
                        ['phone', 'Tout sur votre téléphone', 'Paiements, retards, quittances : visibles où que vous soyez.'],
                        ['users', 'Un gestionnaire sur place', 'Il encaisse le cash et confirme les paiements. Chaque action est enregistrée.'],
                        ['bell', 'Résumé chaque mois', 'Un bilan sur WhatsApp : encaissé, en retard, à relancer.'],
                    ] as [$icon, $title, $text])
                        <li class="flex gap-4 rounded-3xl bg-forest-800/70 p-5 ring-1 ring-white/5">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-lime-300 text-forest-900"><x-ui.icon :name="$icon" class="h-6 w-6" /></span>
                            <div>
                                <h3 class="text-lg font-extrabold">{{ $title }}</h3>
                                <p class="mt-1 text-forest-100">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Sécurité --}}
        <section class="mx-auto max-w-6xl px-4 py-20">
            <div class="flex flex-col items-center gap-8 rounded-3xl bg-white p-8 text-center shadow-sm ring-1 ring-forest-900/5 md:flex-row md:p-12 md:text-left">
                <span class="flex h-24 w-24 shrink-0 items-center justify-center rounded-3xl bg-forest-700 text-lime-300"><x-ui.icon name="shield" class="h-12 w-12" /></span>
                <div>
                    <h2 class="text-2xl font-extrabold text-forest-900 sm:text-3xl">Votre argent ne passe jamais par nous.</h2>
                    <p class="mt-3 max-w-2xl text-lg leading-relaxed text-forest-800/75">
                        Le locataire paie directement sur votre numéro Mobile Money ou votre compte marchand.
                        LoyerPro sert seulement à suivre, prévenir et envoyer les quittances. LoyerPro ne prend aucune commission sur vos loyers.
                    </p>
                </div>
            </div>
        </section>

        {{-- Tarifs --}}
        <section id="tarifs" class="scroll-mt-20 bg-cream-dark/70 py-20">
            <div class="mx-auto max-w-6xl px-4">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-sm font-extrabold uppercase tracking-widest text-forest-500">Tarifs clairs</p>
                    <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-forest-900 sm:text-4xl">Commencez gratuit. Payez seulement si ça vous aide.</h2>
                    <p class="mt-3 text-forest-800/75">Prix par logement et par mois. Paiement annuel : <strong class="text-forest-900">2 mois offerts</strong>.</p>
                </div>

                <div class="mt-12 grid items-start gap-6 lg:grid-cols-3">
                    {{-- Découverte --}}
                    <div class="rounded-3xl bg-white p-7 shadow-sm ring-1 ring-forest-900/5">
                        <h3 class="text-lg font-extrabold text-forest-900">Découverte</h3>
                        <p class="mt-1 text-sm text-forest-700">Pour essayer</p>
                        <p class="mt-5 text-4xl font-extrabold text-forest-900">0 F</p>
                        <p class="text-sm text-forest-600">jusqu'à {{ $freeUnits }} logements</p>
                        <a href="{{ route('register') }}" class="mt-6 flex w-full items-center justify-center rounded-2xl bg-forest-50 px-5 py-3.5 font-bold text-forest-800 ring-1 ring-forest-200 hover:bg-forest-100">Commencer</a>
                        <ul class="mt-6 space-y-3 text-sm">
                            @foreach (['Paiement Mobile Money direct', 'Quittances PDF sur WhatsApp', 'Tableau de bord des impayés', 'Paiements en espèces'] as $f)
                                <li class="flex gap-2"><x-ui.icon name="check" class="h-5 w-5 text-forest-500" /> {{ $f }}</li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Essentiel --}}
                    <div class="relative rounded-3xl bg-forest-800 p-7 text-white shadow-xl ring-4 ring-lime-300 lg:-mt-4">
                        <span class="absolute -top-3.5 left-1/2 -translate-x-1/2 rounded-full bg-lime-300 px-3 py-1 text-xs font-extrabold text-forest-900">Le plus choisi</span>
                        <h3 class="text-lg font-extrabold">Essentiel</h3>
                        <p class="mt-1 text-sm text-forest-100">Pour ne plus relancer</p>
                        <p class="mt-5 text-4xl font-extrabold">{{ $fcfa($ess['per_unit']) }} F</p>
                        <p class="text-sm text-forest-100">par logement / mois · minimum {{ $fcfa($ess['minimum']) }} F</p>
                        <a href="{{ route('register') }}" class="mt-6 flex w-full items-center justify-center rounded-2xl bg-lime-300 px-5 py-3.5 font-extrabold text-forest-900 hover:bg-lime-200">Choisir Essentiel</a>
                        <ul class="mt-6 space-y-3 text-sm">
                            <li class="flex gap-2 font-bold text-lime-200"><x-ui.icon name="check" class="h-5 w-5" /> Tout Découverte, plus :</li>
                            @foreach (['Rappels WhatsApp automatiques', 'Résumé mensuel', 'Exports PDF et Excel', 'Logements illimités'] as $f)
                                <li class="flex gap-2"><x-ui.icon name="check" class="h-5 w-5 text-lime-300" /> {{ $f }}</li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Pro --}}
                    <div class="rounded-3xl bg-white p-7 shadow-sm ring-1 ring-forest-900/5">
                        <h3 class="text-lg font-extrabold text-forest-900">Pro</h3>
                        <p class="mt-1 text-sm text-forest-700">Pour gérer à distance</p>
                        <p class="mt-5 text-4xl font-extrabold text-forest-900">{{ $fcfa($pro['per_unit']) }} F</p>
                        <p class="text-sm text-forest-600">par logement / mois · minimum {{ $fcfa($pro['minimum']) }} F</p>
                        <a href="{{ route('register') }}" class="mt-6 flex w-full items-center justify-center rounded-2xl bg-action px-5 py-3.5 font-bold text-on-action hover:bg-action-hover">Choisir Pro</a>
                        <ul class="mt-6 space-y-3 text-sm">
                            <li class="flex gap-2 font-bold text-forest-700"><x-ui.icon name="check" class="h-5 w-5" /> Tout Essentiel, plus :</li>
                            @foreach (['Paiement en ligne FedaPay / KKiaPay', 'Paiement reconnu automatiquement', 'Gestionnaire délégué', 'Idéal pour la diaspora'] as $f)
                                <li class="flex gap-2"><x-ui.icon name="check" class="h-5 w-5 text-forest-500" /> {{ $f }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <p class="mt-8 text-center text-sm text-forest-700">Exemple : 10 logements en Essentiel = {{ $fcfa(max(10 * $ess['per_unit'], $ess['minimum'])) }} F par mois, soit {{ $fcfa($ess['per_unit']) }} F par logement.</p>
            </div>
        </section>

        {{-- FAQ --}}
        <section class="mx-auto max-w-3xl px-4 py-20">
            <h2 class="text-center text-3xl font-extrabold tracking-tight text-forest-900 sm:text-4xl">Questions fréquentes</h2>
            <div class="mt-10 space-y-3">
                @foreach ([
                    ['Mon locataire doit-il installer une application ?', 'Non. Il reçoit un message WhatsApp avec un lien. Il clique, il paie par Mobile Money. C\'est tout.'],
                    ['Est-ce que LoyerPro garde mon argent ?', 'Jamais. L\'argent va directement sur votre numéro Mobile Money ou votre compte marchand FedaPay / KKiaPay.'],
                    ['Et si mon locataire paie en espèces ?', 'Vous (ou votre gestionnaire) notez le paiement en 2 clics. La quittance part quand même.'],
                    ['J\'habite à l\'étranger, ça marche ?', 'Oui. Vous suivez tout depuis votre téléphone et vous pouvez donner un accès limité à une personne de confiance sur place.'],
                    ['Puis-je arrêter quand je veux ?', 'Oui. Pas d\'engagement. Vous revenez à l\'offre gratuite quand vous voulez et vos données restent à vous.'],
                ] as [$q, $a])
                    <details class="group rounded-2xl bg-white p-5 shadow-sm ring-1 ring-forest-900/5 open:ring-forest-300">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-bold text-forest-900">
                            {{ $q }}
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-lime-200 text-forest-800 transition group-open:rotate-45"><x-ui.icon name="plus" class="h-4 w-4" /></span>
                        </summary>
                        <p class="mt-3 leading-relaxed text-forest-800/80">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        {{-- Appel final --}}
        <section class="px-4 pb-20">
            <div class="relative mx-auto max-w-5xl overflow-hidden rounded-[2rem] bg-forest-700 px-6 py-14 text-center text-white sm:px-12">
                <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-lime-300/20 blur-2xl"></div>
                <h2 class="relative text-3xl font-extrabold tracking-tight sm:text-4xl">Ce mois-ci, encaissez sans stress.</h2>
                <p class="relative mx-auto mt-3 max-w-xl text-lg text-forest-100">Créez votre compte avec votre numéro de téléphone. Gratuit jusqu'à {{ $freeUnits }} logements.</p>
                <a href="{{ route('register') }}" class="relative mt-8 inline-flex items-center justify-center gap-2 rounded-2xl bg-lime-300 px-8 py-4 text-lg font-extrabold text-forest-900 shadow-lg hover:bg-lime-200">
                    <x-ui.icon name="user-plus" class="h-6 w-6" /> Créer mon compte gratuit
                </a>
            </div>
        </section>
    </main>

    <footer class="border-t border-forest-900/10 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-8 text-sm text-forest-700 sm:flex-row">
            <a href="{{ route('home') }}" class="text-lg font-extrabold text-forest-800">Loyer<span class="ml-0.5 rounded-md bg-lime-300 px-1 text-forest-900">Pro</span></a>
            <p>Fait au Bénin 🇧🇯 pour les propriétaires d'ici et d'ailleurs.</p>
            <div class="flex gap-5 font-semibold">
                <a href="{{ route('login') }}" class="hover:text-forest-900">Connexion</a>
                <a href="{{ route('register') }}" class="hover:text-forest-900">Inscription</a>
            </div>
        </div>
        <p class="pb-6 text-center text-xs text-forest-500">© {{ now()->year }} LoyerPro</p>
    </footer>

    {{-- Bouton fixe sur mobile --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-forest-900/10 bg-cream/95 p-3 backdrop-blur sm:hidden">
        <a href="{{ route('register') }}" class="flex w-full items-center justify-center gap-2 rounded-2xl bg-lime-300 py-3.5 text-base font-extrabold text-forest-900">
            <x-ui.icon name="user-plus" class="h-5 w-5" /> Commencer gratuitement
        </a>
    </div>
    <div class="h-20 sm:hidden"></div>
</body>
</html>
