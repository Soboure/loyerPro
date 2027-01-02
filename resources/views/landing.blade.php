@php
    $fcfa = fn (int $n) => \App\Support\Format::amount($n);
    $month = now()->locale('fr');
    $monthName = $month->translatedFormat('F Y');
    $ofMonth = (in_array($month->month, [4, 8, 10]) ? "d'" : 'de ').$month->translatedFormat('F Y');

    // Maison d'exemple montrée en haut de page.
    $rows = [
        ['Koffi Agbo', 'Chambre 1', 35000, \App\Enums\DueStatus::Paid],
        ['Awa Salami', 'Chambre 2', 35000, \App\Enums\DueStatus::Paid],
        ['Rodrigue Kpadonou', 'Chambre-salon', 60000, \App\Enums\DueStatus::Overdue],
        ['Mariam Bello', 'Boutique', 75000, \App\Enums\DueStatus::Paid],
    ];
    $expected = array_sum(array_column($rows, 2));
    $collected = array_sum(array_map(fn ($r) => $r[3] === \App\Enums\DueStatus::Paid ? $r[2] : 0, $rows));

    // Curseur « Combien de logements ? » : la première offre assez grande est proposée.
    $fits = [];
    foreach (\App\Services\Billing\Plans::MAX_UNITS as $key => $max) {
        $fits[] = ['name' => \App\Enums\SubscriptionPlan::from($key)->label(), 'max' => $max, 'price' => $fcfa($pricing[$key] ?? 0)];
    }

    // Offre gratuite, présentée à côté des offres payantes (Plans::CARDS).
    $offers = [
        'decouverte' => [
            'tagline' => 'Pour essayer avec une petite maison',
            'points' => ["Jusqu'à {$freeUnits} logements", 'Reçus sur WhatsApp'],
            'missing' => ['Rappels automatiques aux locataires', 'Paiement en ligne', 'Gestionnaire sur place', 'Résumé chaque mois', 'Exports PDF et Excel'],
        ],
    ] + $cards;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ \App\Support\Theme::current() }}" class="scroll-smooth motion-reduce:scroll-auto">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} : encaissez vos loyers par Mobile Money, reçus sur WhatsApp</title>
    <meta name="description" content="Suivez vos loyers, encaissez par Mobile Money et envoyez les reçus sur WhatsApp. Gratuit jusqu'à {{ $freeUnits }} logements. Pour les propriétaires au Bénin et dans la diaspora.">
    <meta property="og:title" content="LoyerPro : encaissez vos loyers, ne courez plus après">
    <meta property="og:description" content="Mobile Money, reçus PDF et rappels WhatsApp. Même depuis l'étranger.">
    <meta property="og:type" content="website">
    @include('layouts.partials.pwa-head', ['bar' => 'header'])
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-forest-900 antialiased">
    @if (config('services.sms.driver') === 'screen')
        <div class="bg-amber-400 px-4 py-1 text-center text-xs font-semibold text-amber-950">Serveur de test : SMS et paiements simulés</div>
    @endif

    {{-- En-tête flottant --}}
    <header class="sticky top-0 z-30 h-0 text-white">
        <div class="px-2 pt-2 sm:px-3 sm:pt-3">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 rounded-full border border-white/10 bg-forest-900/85 pl-5 pr-2.5 backdrop-blur-md sm:pl-7">
                <a href="{{ route('home') }}" class="text-xl font-bold tracking-tight sm:text-2xl">Loyer<span class="text-lime-300">Pro</span></a>
                <nav class="hidden items-center gap-8 font-medium text-forest-100 lg:flex">
                    <a href="#fonctions" class="hover:text-white">Fonctions</a>
                    <a href="#tarifs" class="hover:text-white">Tarifs</a>
                    <a href="#diaspora" class="hover:text-white">Depuis l'étranger</a>
                    <a href="#securite" class="hover:text-white">Sécurité</a>
                </nav>
                <div class="flex items-center gap-1 sm:gap-3">
                    <a href="{{ route('login') }}" class="px-2 py-2.5 text-sm font-semibold hover:text-lime-300 sm:text-base">Connexion</a>
                    <a href="{{ route('register') }}" class="rounded-full bg-lime-300 px-4 py-2.5 text-sm font-semibold text-forest-900 hover:bg-lime-200 sm:px-5 sm:text-base">S'inscrire</a>
                </div>
            </div>
        </div>
    </header>

    <main>
        {{-- Haut de page : la promesse, puis une maison dont les fenêtres s'allument quand le loyer est payé --}}
        <section class="landing-night relative overflow-hidden text-white">
            <div class="relative z-10 mx-auto max-w-6xl px-4 pt-32 text-center sm:px-6 sm:pt-40">
                <h1 class="text-balance text-[2.75rem] font-medium leading-[1.04] tracking-[-0.04em] sm:text-6xl lg:text-[5.25rem]">
                    Encaissez vos loyers.
                    <span class="block text-lime-200">Ne courez plus après.</span>
                </h1>
                <p class="mx-auto mt-6 max-w-xl text-balance text-lg leading-relaxed text-forest-100 sm:text-xl">
                    Vos locataires paient par Mobile Money. Leur reçu part sur WhatsApp. Vous voyez qui a payé.
                </p>
                <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-full bg-lime-300 px-7 py-4 text-lg font-semibold text-forest-900 hover:bg-lime-200">Créer mon compte gratuit</a>
                    <a href="#tarifs" class="inline-flex items-center justify-center rounded-full border border-white/20 bg-white/10 px-7 py-4 text-lg font-semibold hover:bg-white/20">Voir les tarifs</a>
                </div>
            </div>

            <div class="relative mx-auto mt-10 max-w-6xl px-4 sm:px-6 lg:mt-4 lg:h-[35rem]">
                {{-- Maison : fenêtre allumée = loyer payé, fenêtre rouge = loyer en retard --}}
                <svg viewBox="0 0 1200 560" class="relative left-1/2 w-[46rem] max-w-none -translate-x-1/2 sm:w-[62rem] lg:absolute lg:bottom-0 lg:w-[60rem] xl:w-[75rem]" role="img" aria-label="Une maison de location la nuit. Les fenêtres allumées sont les loyers payés, la fenêtre rouge est un loyer en retard.">
                    <g class="fill-forest-900">
                        <path d="M0 560V372h120v-50h130v238zM960 560V300h110v84h130v176z" />
                    </g>
                    <g class="fill-forest-800">
                        <path d="M190 560V330l95-58 95 58v230zM820 560V348h190v212z" />
                    </g>
                    <g class="fill-forest-600">
                        @foreach ([[232, 372], [300, 372], [232, 458], [300, 458], [852, 390], [914, 390], [852, 470], [914, 470]] as [$x, $y])
                            <rect x="{{ $x }}" y="{{ $y }}" width="38" height="46" rx="3" />
                        @endforeach
                    </g>
                    {{-- Immeuble --}}
                    <rect x="372" y="96" width="456" height="464" class="fill-forest-700" />
                    <rect x="356" y="82" width="488" height="18" rx="3" class="fill-forest-500" />
                    <path d="M640 82V42h70v40z" class="fill-forest-600" /><path d="M632 42h86" stroke-width="8" stroke-linecap="round" class="stroke-forest-500" />
                    @php($late = 7)
                    @for ($i = 0; $i < 15; $i++)
                        @php($x = 404 + ($i % 5) * 82)
                        @php($y = 126 + intdiv($i, 5) * 104)
                        <rect x="{{ $x }}" y="{{ $y }}" width="64" height="66" rx="4" class="fill-forest-900" />
                        <g @class(['landing-window', 'fill-lime-300' => $i !== $late, 'fill-late' => $i === $late]) style="animation-delay: {{ 300 + (($i * 7) % 15) * 110 }}ms">
                            <rect x="{{ $x }}" y="{{ $y }}" width="64" height="66" rx="4" />
                        </g>
                        <path d="M{{ $x + 32 }} {{ $y }}v66M{{ $x }} {{ $y + 26 }}h64" stroke-width="3" class="stroke-forest-700" />
                        <rect x="{{ $x - 5 }}" y="{{ $y + 66 }}" width="74" height="7" rx="2" class="fill-forest-500" />
                    @endfor
                    {{-- Boutique et porte --}}
                    <rect x="404" y="462" width="196" height="98" class="landing-window fill-lime-200" style="animation-delay: 900ms" />
                    <path d="M469 462v98M535 462v98" stroke-width="4" class="stroke-forest-700" />
                    <path d="M392 440h220l12 30H380z" class="fill-lime-400" />
                    <path d="M436 440l-7 30M480 440l-4 30M524 440l4 30M568 440l7 30" stroke-width="10" class="stroke-forest-50" />
                    <rect x="668" y="458" width="64" height="102" rx="4" class="fill-forest-900" /><circle cx="720" cy="512" r="4" class="fill-lime-300" />
                </svg>

                {{-- Ce que voit le locataire --}}
                <div class="landing-glass relative mx-auto -mt-10 w-full max-w-sm rounded-3xl p-6 lg:absolute lg:left-6 lg:top-24 lg:mt-0 lg:w-72">
                    <p class="text-forest-100">Loyer de Koffi, Chambre 1</p>
                    <p class="mt-1 text-4xl font-medium tracking-tight tabular-nums">35 000 <span class="text-base text-forest-200">FCFA</span></p>
                    <ul class="mt-5 space-y-2">
                        @foreach ([['MTN', 'MTN MoMo', 'bg-[#ffcc00] text-black', true], ['Moov', 'Moov Money', 'bg-[#0066b3] text-white', false]] as [$tag, $name, $color, $on])
                            <li @class(['flex items-center gap-3 rounded-xl p-2.5', 'bg-white/15 ring-1 ring-white/40' => $on, 'bg-white/5' => ! $on])>
                                <span class="{{ $color }} flex h-9 w-11 items-center justify-center rounded-lg text-xs font-bold">{{ $tag }}</span>
                                <span class="flex-1 font-semibold">{{ $name }}</span>
                                @if ($on)<x-ui.icon name="check" class="text-lime-300" />@endif
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-4 rounded-full bg-lime-300 py-3 text-center font-semibold text-forest-900">Payer 35 000 FCFA</p>
                </div>

                {{-- Ce que voit le propriétaire --}}
                <div class="landing-glass relative mx-auto mb-10 mt-4 w-full max-w-sm rounded-3xl p-6 lg:absolute lg:right-6 lg:top-36 lg:my-0 lg:w-80">
                    <p class="text-forest-100">Reçus en {{ $month->translatedFormat('F') }}</p>
                    <p class="mt-1 text-4xl font-medium tracking-tight tabular-nums">{{ $fcfa($collected) }} <span class="text-base text-forest-200">FCFA</span></p>
                    <ul class="mt-5 space-y-3.5">
                        @foreach ($rows as [$name, $unit, $amount, $status])
                            @php($paid = $status === \App\Enums\DueStatus::Paid)
                            <li class="flex items-center gap-3">
                                <span @class(['flex h-9 w-9 shrink-0 items-center justify-center rounded-full', 'bg-paid text-white' => $paid, 'bg-late text-white' => ! $paid])><x-ui.icon :name="$paid ? 'check' : 'clock'" /></span>
                                <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $name }}</span><span class="block text-sm text-forest-200">{{ $unit }}</span></span>
                                <span class="text-right font-semibold tabular-nums">{{ $fcfa($amount) }}@if (! $paid)<span class="block text-sm font-medium text-red-200">En retard</span>@endif</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        {{-- Fonctions --}}
        <section id="fonctions" class="scroll-mt-20">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:py-28">
                <div class="text-center">
                    <h2 class="text-balance text-4xl font-medium leading-[1.06] tracking-[-0.035em] sm:text-5xl lg:text-6xl">Le cahier des loyers, <span class="sm:block">en plus simple</span></h2>
                    <p class="mx-auto mt-5 max-w-lg text-lg text-forest-600">Paiements, rappels et reçus au même endroit, sur votre téléphone.</p>
                </div>

                <div class="mt-14 grid gap-4 lg:grid-cols-6">
                    {{-- Suivi du mois --}}
                    <article class="rounded-[1.75rem] bg-forest-50 p-5 sm:p-8 lg:col-span-4">
                        <h3 class="text-2xl font-semibold tracking-tight">Qui a payé, qui est en retard</h3>
                        <p class="mt-1.5 text-lg text-forest-600">Vous ouvrez LoyerPro et vous savez.</p>
                        <div class="mt-7 rounded-2xl bg-white p-5 sm:p-6">
                            <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-1">
                                <div><p class="text-forest-500">Maison Akpakpa, {{ $monthName }}</p>
                                    <p class="mt-0.5 text-3xl font-medium tracking-tight tabular-nums sm:text-4xl">{{ $fcfa($collected) }} <span class="text-base text-forest-500">FCFA reçus</span></p></div>
                                <p class="text-forest-500">sur {{ $fcfa($expected) }}</p>
                            </div>
                            <div class="mt-4 flex gap-1.5" aria-hidden="true">
                                @foreach ($rows as [, , $amount, $status])
                                    <span @class(['h-4 rounded-full', 'bg-paid' => $status === \App\Enums\DueStatus::Paid, 'bg-late' => $status !== \App\Enums\DueStatus::Paid]) style="flex: {{ $amount }}"></span>
                                @endforeach
                            </div>
                            <ul class="mt-5 grid gap-x-8 sm:grid-cols-2">
                                @foreach ($rows as [$name, $unit, $amount, $status])
                                    @php($paid = $status === \App\Enums\DueStatus::Paid)
                                    <li class="flex items-center justify-between gap-3 border-t border-forest-100 py-3.5">
                                        <span class="min-w-0"><span class="block truncate font-semibold">{{ $name }}</span><span class="text-sm text-forest-500">{{ $unit }}</span></span>
                                        <span @class(['flex shrink-0 items-center gap-1 rounded-full px-3 py-1.5 text-sm font-semibold', 'bg-paid-soft text-paid-dark' => $paid, 'bg-late-soft text-late-dark' => ! $paid])><x-ui.icon :name="$paid ? 'check' : 'clock'" class="h-4! w-4!" /> {{ $status->label() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </article>

                    {{-- Rappels --}}
                    <article class="landing-ochre flex flex-col rounded-[1.75rem] p-5 sm:p-8 lg:col-span-2">
                        <h3 class="text-2xl font-semibold tracking-tight">Des rappels sans appeler</h3>
                        <p class="mt-1.5 text-lg">Ils partent seuls sur WhatsApp, dès l'offre Essentiel.</p>
                        <div class="mt-auto pt-8">
                            <div class="mx-6 rounded-t-2xl bg-white/50 px-4 pb-5 pt-3 font-semibold">3 jours avant</div>
                            <div class="relative mx-3 -mt-2 rounded-t-2xl bg-white/75 px-4 pb-5 pt-3 font-semibold">Le jour du loyer</div>
                            <div class="relative -mt-2 rounded-2xl bg-white p-5">
                                <p class="font-semibold text-late-dark">3 jours de retard</p>
                                <p class="mt-2 leading-relaxed">Bonjour Rodrigue, le loyer {{ $ofMonth }} (60 000 F) prévu le 5 est en retard.</p>
                                <p class="mt-2 flex items-center gap-2 font-semibold underline underline-offset-4"><x-ui.icon name="link" /> Payer ici</p>
                            </div>
                        </div>
                    </article>

                    {{-- Mobile Money --}}
                    <article class="flex flex-col rounded-[1.75rem] bg-cream-dark p-5 sm:p-8 lg:col-span-2">
                        <h3 class="text-2xl font-semibold tracking-tight">Mobile Money ou espèces</h3>
                        <p class="mt-1.5 text-lg text-forest-600">Le locataire n'a rien à installer.</p>
                        <ul class="mt-auto space-y-2.5 pt-8">
                            @foreach ([['MTN', 'MTN MoMo', 'bg-[#ffcc00] text-black'], ['Moov', 'Moov Money', 'bg-[#0066b3] text-white'], ['', 'Espèces', 'bg-paid text-white']] as [$tag, $name, $color])
                                <li class="flex items-center gap-4 rounded-2xl bg-white p-3.5 text-lg font-semibold">
                                    <span class="{{ $color }} flex h-11 w-14 items-center justify-center rounded-xl text-sm font-bold">@if ($tag){{ $tag }}@else<x-ui.icon name="cash" class="h-6! w-6!" />@endif</span> {{ $name }}
                                </li>
                            @endforeach
                        </ul>
                    </article>

                    {{-- Reçu --}}
                    <article class="flex flex-col rounded-[1.75rem] bg-paid-soft p-5 sm:p-8 lg:col-span-2">
                        <h3 class="text-2xl font-semibold tracking-tight">Le reçu part tout seul</h3>
                        <p class="mt-1.5 text-lg text-forest-700">Dès que le paiement est confirmé.</p>
                        <div class="mt-auto pt-8">
                            <div class="rounded-2xl bg-white p-5">
                                <div class="flex items-center justify-between"><p class="font-semibold">Koffi Agbo</p><span class="flex items-center gap-1 rounded-full bg-paid-soft px-3 py-1 text-sm font-semibold text-paid-dark"><x-ui.icon name="check" class="h-4! w-4!" /> Payé</span></div>
                                <p class="text-sm text-forest-500">Chambre 1, {{ $monthName }}</p>
                                <p class="mt-3 text-4xl font-medium tracking-tight tabular-nums">35 000 <span class="text-base text-forest-500">FCFA</span></p>
                                <p class="mt-5 flex items-center gap-3 rounded-xl bg-forest-50 p-3 font-semibold"><x-ui.icon name="document" class="h-7! w-7!" /> Reçu envoyé sur WhatsApp</p>
                            </div>
                        </div>
                    </article>

                    {{-- Gestionnaire --}}
                    <article class="flex flex-col rounded-[1.75rem] bg-forest-800 p-5 text-white sm:p-8 lg:col-span-2">
                        <h3 class="text-2xl font-semibold tracking-tight">Une personne sur place</h3>
                        <p class="mt-1.5 text-lg text-forest-100">Elle encaisse pour vous, avec l'offre Pro.</p>
                        <ul class="mt-auto space-y-2.5 pt-8">
                            @foreach ([['Noter un paiement en espèces', true], ['Confirmer un paiement', true], ['Changer vos réglages', false]] as [$right, $ok])
                                <li class="flex items-center gap-3 rounded-2xl bg-white/10 p-4 font-semibold">
                                    <span @class(['flex h-7 w-7 shrink-0 items-center justify-center rounded-full', 'bg-paid' => $ok, 'bg-late' => ! $ok])><x-ui.icon :name="$ok ? 'check' : 'x'" class="h-4! w-4!" /></span>
                                    {{ $right }}<span class="sr-only">{{ $ok ? ': autorisé' : ': interdit' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        {{-- Tarifs --}}
        <section id="tarifs" class="scroll-mt-20">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="landing-night grid gap-12 overflow-hidden rounded-[2rem] p-6 text-white sm:p-12 lg:grid-cols-[1.15fr_1fr] lg:items-center">
                    <div>
                        <h2 class="text-balance text-3xl font-medium leading-tight tracking-[-0.03em] sm:text-5xl">Nous ne prenons rien sur vos loyers</h2>
                        <p class="mt-8 text-8xl font-medium leading-none tracking-[-0.05em] text-lime-200 sm:text-[10rem]">0{{ "\u{00A0}" }}%</p>
                        <p class="mt-4 text-lg text-forest-100">de commission LoyerPro. Vous payez seulement un prix fixe par mois.</p>
                        <p class="mt-3 max-w-md text-forest-200">Si vous activez le paiement en ligne, FedaPay ou KKiaPay applique ses propres frais.</p>
                    </div>
                    <form action="{{ route('register') }}" class="rounded-3xl bg-white p-6 text-forest-900 sm:p-8" id="simulateur" data-offers='@json($fits)'>
                        <label for="units" class="text-lg font-semibold">Combien de logements avez-vous ?</label>
                        <p class="mt-3 text-6xl font-medium tracking-tight tabular-nums"><output for="units" id="units-out">15</output></p>
                        <input id="units" type="range" min="1" max="{{ \App\Services\Billing\Plans::MAX_UNITS[$recommended] + 10 }}" value="15" class="landing-range mt-5 w-full">
                        <div class="mt-6 flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-forest-50 p-5" aria-live="polite">
                            <p class="text-lg">Offre <strong class="font-semibold" id="offer-name">{{ $fits[2]['name'] }}</strong></p>
                            <p class="whitespace-nowrap text-3xl font-medium tracking-tight tabular-nums"><span id="offer-price">{{ $fits[2]['price'] }}</span> F <span class="text-base tracking-normal text-forest-600">par mois</span></p>
                        </div>
                        <button type="submit" class="mt-5 w-full rounded-full bg-lime-300 px-6 py-4 text-lg font-semibold text-forest-900 hover:bg-lime-200">Créer mon compte</button>
                    </form>
                </div>

                <p class="mx-auto mt-14 max-w-2xl text-center text-lg text-forest-600">Sans engagement. Si vous payez à l'année, 2 mois sont offerts. Mobile Money et espèces sont compris dans toutes les offres.</p>

                <div class="mt-8 grid overflow-hidden rounded-[1.75rem] border border-forest-200 bg-white lg:grid-cols-4">
                    @foreach ($offers as $key => $card)
                        @php($best = $key === $recommended)
                        @php($label = \App\Enums\SubscriptionPlan::from($key)->label())
                        <div @class(['flex flex-col border-forest-200 p-6 max-lg:not-first:border-t lg:not-first:border-l', 'bg-forest-800 text-white' => $best])>
                            <p @class(['text-sm font-semibold text-lime-300 lg:min-h-6', 'max-lg:hidden' => ! $best])>{{ $best ? 'Le meilleur choix' : '' }}</p>
                            <h3 class="text-xl font-semibold">{{ $label }}</h3>
                            <p @class(['mt-1 lg:min-h-12', 'text-forest-100' => $best, 'text-forest-600' => ! $best])>{{ $card['tagline'] }}</p>
                            <p class="mt-5 whitespace-nowrap text-3xl font-semibold tabular-nums">{{ $fcfa($pricing[$key] ?? 0) }} F <span @class(['text-base font-normal', 'text-forest-100' => $best, 'text-forest-600' => ! $best])>par mois</span></p>
                            <a href="{{ route('register') }}" @class(['mt-5 flex items-center justify-center rounded-full px-4 py-3.5 font-semibold', 'bg-lime-300 text-forest-900 hover:bg-lime-200' => $best, 'ring-1 ring-inset ring-forest-300 hover:bg-forest-50' => ! $best])>{{ isset($pricing[$key]) ? 'Choisir '.$label : 'Commencer' }}</a>
                            <ul class="mt-6 space-y-3">
                                @foreach ($card['points'] as $point)
                                    <li class="flex gap-2.5"><x-ui.icon name="check" @class(['mt-0.5 h-5 w-5', 'text-lime-300' => $best, 'text-paid-dark' => ! $best]) /> {{ $point }}</li>
                                @endforeach
                                @foreach ($card['missing'] as $point)
                                    <li class="flex gap-2.5 text-forest-400"><x-ui.icon name="x" class="mt-0.5 h-5 w-5" /><span><span class="sr-only">Non inclus :</span> {{ $point }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Depuis l'étranger --}}
        <section id="diaspora" class="scroll-mt-20">
            <div class="mx-auto max-w-6xl px-4 pt-20 sm:px-6 lg:pt-28">
                <div class="grid gap-12 rounded-[2rem] bg-cream-dark p-6 sm:p-12 lg:grid-cols-2 lg:items-center">
                    <div>
                        <h2 class="text-balance text-4xl font-medium leading-[1.06] tracking-[-0.035em] sm:text-5xl">Vous êtes loin, vos loyers sont sous vos yeux</h2>
                        <p class="mt-5 max-w-md text-lg leading-relaxed text-forest-700">Inscrivez-vous avec votre numéro, même étranger. À chaque paiement, vous recevez un message. Plus besoin d'appeler la famille.</p>
                        <ul class="mt-8 flex flex-wrap gap-2.5">
                            @foreach ([
                                ['France', '90deg, #0055a4 33%, #fff 33% 67%, #ef4135 67%'],
                                ['Belgique', '90deg, #000 33%, #fae042 33% 67%, #ed2939 67%'],
                                ['Italie', '90deg, #009246 33%, #fff 33% 67%, #ce2b37 67%'],
                                ['Allemagne', '#000 33%, #d00 33% 67%, #ffce00 67%'],
                                ["Côte d'Ivoire", '90deg, #f77f00 33%, #fff 33% 67%, #009e60 67%'],
                                ['Gabon', '#009e60 33%, #fcd116 33% 67%, #3a75c4 67%'],
                            ] as [$country, $flag])
                                <li class="flex items-center gap-2.5 rounded-full bg-white py-2 pl-2 pr-4 font-semibold"><span class="h-7 w-7 rounded-full ring-1 ring-forest-900/10" style="background: linear-gradient({{ $flag }})"></span>{{ $country }}</li>
                            @endforeach
                            <li class="flex items-center rounded-full bg-white px-4 py-2 font-semibold">et ailleurs</li>
                        </ul>
                    </div>
                    <div class="rounded-3xl bg-forest-800 p-4 sm:p-6">
                        <p class="flex items-center gap-3 px-1 pb-4 text-lg font-semibold text-white"><x-ui.icon name="chat" class="h-7! w-7!" /> Vos messages WhatsApp</p>
                        <div class="space-y-3 text-lg leading-relaxed">
                            <p class="rounded-2xl rounded-tl-none bg-white p-4"><strong class="font-semibold">Koffi Agbo</strong> a payé <strong class="font-semibold">35 000 F</strong> pour Chambre 1. Reste dû pour ce mois : 0 F.</p>
                            <p class="rounded-2xl rounded-tl-none bg-white p-4"><strong class="font-semibold">Mariam Bello</strong> a payé <strong class="font-semibold">75 000 F</strong> pour Boutique. Reste dû pour ce mois : 0 F.</p>
                            <p class="rounded-2xl rounded-tl-none bg-white p-4">Résumé {{ $ofMonth }} : <strong class="font-semibold">{{ $fcfa($collected) }} F</strong> encaissés sur {{ $fcfa($expected) }} F attendus. En retard : Rodrigue Kpadonou.</p>
                        </div>
                        <p class="px-1 pt-4 text-forest-200">Exemples. Le résumé du mois est dans l'offre Pro.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Application sur le téléphone (PWA) : pas de Play Store, on l'installe depuis le site --}}
        <section id="application" class="scroll-mt-20">
            <div class="mx-auto max-w-6xl px-4 pt-20 sm:px-6 lg:pt-28">
                <div class="grid items-center gap-10 overflow-hidden rounded-[2rem] bg-forest-800 p-6 text-white sm:p-12 lg:grid-cols-[1.3fr_1fr]">
                    <div>
                        <h2 class="text-balance text-4xl font-medium leading-[1.06] tracking-[-0.035em] sm:text-5xl">LoyerPro sur votre téléphone, comme une application</h2>
                        <p class="mt-5 max-w-lg text-lg leading-relaxed text-forest-100">Rien à télécharger sur le Play Store. Installez LoyerPro depuis ce site : son icône s'ajoute à votre écran d'accueil et s'ouvre en plein écran, même avec une petite connexion.</p>
                        <button type="button" data-pwa-install-menu
                            class="mt-8 inline-flex min-h-14 items-center justify-center gap-3 rounded-full bg-lime-300 px-7 text-lg font-semibold text-forest-900 hover:bg-lime-200">
                            <x-ui.icon name="download" class="h-6! w-6!" /> Installer LoyerPro
                        </button>
                        <dl class="mt-8 grid gap-4 text-forest-100 sm:grid-cols-2">
                            <div><dt class="font-semibold text-white">Android</dt><dd class="mt-1">Touchez « Installer », ou le menu <span aria-hidden="true">⋮</span> puis « Installer l'application ».</dd></div>
                            <div><dt class="font-semibold text-white">iPhone</dt><dd class="mt-1">Dans Safari, touchez <x-ui.icon name="share" class="inline h-5! w-5! align-text-bottom text-lime-300" /> Partager, puis « Sur l'écran d'accueil ».</dd></div>
                        </dl>
                    </div>
                    <div class="flex justify-center" aria-hidden="true">
                        <div class="w-56 rounded-[2.5rem] bg-forest-950 p-3 shadow-2xl ring-1 ring-white/10">
                            <div class="grid grid-cols-4 gap-4 rounded-[2rem] bg-gradient-to-b from-forest-600 to-forest-900 px-4 pb-16 pt-10">
                                @foreach (range(1, 7) as $i)
                                    <span class="aspect-square rounded-2xl bg-white/15"></span>
                                @endforeach
                                <span class="flex flex-col items-center gap-1.5">
                                    <img src="/icons/{{ \App\Support\Theme::current() }}/icon-192.png" alt="" class="aspect-square w-full rounded-2xl shadow-lg ring-2 ring-lime-300" width="48" height="48">
                                    <span class="text-[10px] font-semibold">LoyerPro</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Sécurité --}}
        <section id="securite" class="scroll-mt-20">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:py-28">
                <h2 class="text-4xl font-medium leading-[1.06] tracking-[-0.035em] sm:text-5xl lg:text-6xl">Votre argent reste à vous. <span class="sm:block">Vos données aussi.</span></h2>
                <ul class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['cash', 'bg-lime-100', 'Direct chez vous', 'Le locataire paie sur votre numéro ou votre compte marchand. L\'argent ne passe pas par nous.'],
                        ['phone', 'bg-forest-50', 'Un code sur votre numéro', 'À l\'inscription, nous vérifions que le numéro est bien le vôtre.'],
                        ['users', 'bg-late-soft', 'Vous choisissez les droits', 'La personne sur place fait seulement ce que vous lui permettez.'],
                        ['shield', 'bg-paid-soft', 'Libre de partir', 'Vous arrêtez quand vous voulez et vos données restent à vous.'],
                    ] as [$icon, $tint, $title, $text])
                        <li class="{{ $tint }} flex gap-5 rounded-[1.75rem] p-5 sm:block sm:p-6">
                            <div class="flex shrink-0 justify-center sm:h-40 sm:items-center"><span class="flex h-16 w-16 items-center justify-center rounded-full bg-white sm:h-28 sm:w-28"><span class="flex h-12 w-12 items-center justify-center rounded-full bg-forest-800 text-lime-300 sm:h-20 sm:w-20"><x-ui.icon :name="$icon" class="h-6! w-6! sm:h-10! sm:w-10!" /></span></span></div>
                            <div>
                            <h3 class="text-xl sm:mt-4 font-semibold tracking-tight">{{ $title }}</h3>
                            <p class="mt-1.5 leading-relaxed text-forest-700">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Questions --}}
        <section class="mx-auto grid max-w-6xl gap-8 px-4 pb-20 sm:px-6 lg:grid-cols-[1fr_1.6fr] lg:gap-16 lg:pb-28">
            <h2 class="text-balance text-4xl font-medium leading-[1.06] tracking-[-0.035em] sm:text-5xl">Les questions qu'on nous pose</h2>
            <div class="divide-y divide-forest-200 border-y border-forest-200">
                @foreach ([
                    ['Mon locataire doit-il installer une application ?', 'Non. Il reçoit un message WhatsApp avec un lien. Il ouvre le lien et paie par Mobile Money.'],
                    ['Est-ce que LoyerPro garde mon argent ?', 'Non, jamais. L\'argent va sur votre numéro Mobile Money, ou sur votre compte FedaPay ou KKiaPay.'],
                    ['Et si mon locataire paie en espèces ?', 'Vous notez le paiement dans LoyerPro, ou votre gestionnaire le fait. Le locataire a quand même son reçu.'],
                    ['J\'habite à l\'étranger, est-ce que ça marche ?', 'Oui. Vous vous inscrivez avec votre numéro étranger et vous suivez tout depuis votre téléphone. Avec l\'offre Pro, vous pouvez donner un accès limité à une personne sur place.'],
                    ['Puis-je arrêter quand je veux ?', 'Oui, il n\'y a pas d\'engagement. Vous pouvez revenir à l\'offre gratuite et vos données restent à vous.'],
                ] as [$q, $a])
                    <details class="group">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 text-lg font-semibold hover:text-forest-600 [&::-webkit-details-marker]:hidden">
                            {{ $q }}
                            <x-ui.icon name="plus" class="h-6 w-6 transition-transform group-open:rotate-45 motion-reduce:transition-none" />
                        </summary>
                        <p class="max-w-2xl pb-6 text-lg leading-relaxed text-forest-600">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    </main>

    {{-- Dernier appel, avec le pied de page dans le même bloc --}}
    <footer class="p-2 sm:p-3">
        <div class="landing-ochre rounded-[2rem] p-2 sm:p-3">
            <div class="px-4 py-20 text-center lg:py-28">
                <h2 class="text-balance text-5xl font-medium leading-[1.02] tracking-[-0.04em] sm:text-6xl lg:text-7xl">Prêt pour le prochain loyer{{ "\u{00A0}" }}?</h2>
                <p class="mt-5 text-balance text-lg sm:text-xl">Il vous faut seulement votre numéro de téléphone. Gratuit jusqu'à {{ $freeUnits }} logements.</p>
                <a href="{{ route('register') }}" class="mt-8 inline-flex items-center justify-center rounded-full bg-forest-800 px-7 py-4 text-lg font-semibold text-white hover:bg-forest-700">Créer mon compte gratuit</a>
            </div>
            <div class="flex flex-col gap-8 rounded-[1.5rem] bg-white p-6 sm:p-10 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-2xl font-bold tracking-tight">Loyer<span class="text-lime-400">Pro</span></p>
                    <p class="mt-2 max-w-xs text-forest-600">La gestion des loyers pour les propriétaires du Bénin.</p>
                    <p class="mt-6 text-sm text-forest-500">© {{ now()->year }} LoyerPro</p>
                </div>
                <nav class="flex flex-wrap gap-x-7 gap-y-3 font-medium text-forest-700" aria-label="Pied de page">
                    <a href="#fonctions" class="hover:text-forest-900">Fonctions</a>
                    <a href="#tarifs" class="hover:text-forest-900">Tarifs</a>
                    <a href="#diaspora" class="hover:text-forest-900">Depuis l'étranger</a>
                    <a href="#application" class="hover:text-forest-900">Installer l'application</a>
                    <a href="{{ route('login') }}" class="hover:text-forest-900">Connexion</a>
                    <a href="{{ route('register') }}" class="hover:text-forest-900">S'inscrire</a>
                </nav>
            </div>
        </div>
    </footer>

    @include('layouts.partials.pwa-ui', ['aboveNav' => false])

    <script>
        (() => {
            const form = document.getElementById('simulateur');
            const range = document.getElementById('units');
            const offers = JSON.parse(form.dataset.offers);
            const update = () => {
                const units = Number(range.value);
                const offer = offers.find(o => o.max === null || units <= o.max);
                document.getElementById('units-out').textContent = range.value === range.max ? units + ' et plus' : units;
                document.getElementById('offer-name').textContent = offer.name;
                document.getElementById('offer-price').textContent = offer.price;
                range.style.setProperty('--fill', ((units - range.min) / (range.max - range.min)) * 100 + '%');
            };
            range.addEventListener('input', update);
            update();
        })();
    </script>
</body>
</html>
