@php
    $fcfa = fn (int $n) => number_format($n, 0, ',', ' ');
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

    // Offre gratuite, présentée à côté des offres payantes (Plans::CARDS).
    $offers = [
        'decouverte' => [
            'tagline' => 'Pour essayer avec une petite maison',
            'points' => ["Jusqu'à {$freeUnits} logements", 'Quittances sur WhatsApp'],
            'missing' => ['Rappels automatiques aux locataires', 'Paiement en ligne', 'Gestionnaire sur place', 'Résumé chaque mois', 'Exports PDF et Excel'],
        ],
    ] + $cards;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ \App\Support\Theme::current() }}" class="scroll-smooth motion-reduce:scroll-auto">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} : encaissez vos loyers par Mobile Money, quittances sur WhatsApp</title>
    <meta name="description" content="Suivez vos loyers, encaissez par Mobile Money et envoyez les quittances sur WhatsApp. Gratuit jusqu'à {{ $freeUnits }} logements. Pour les propriétaires au Bénin et dans la diaspora.">
    <meta property="og:title" content="LoyerPro : encaissez vos loyers sans courir après vos locataires">
    <meta property="og:description" content="Mobile Money, quittances PDF et rappels WhatsApp. Même depuis l'étranger.">
    <meta property="og:type" content="website">
    @include('layouts.partials.pwa-head', ['bar' => 'header'])
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white text-forest-900 antialiased">
    @if (config('services.sms.driver') === 'screen')
        <div class="bg-amber-400 px-4 py-1 text-center text-xs font-semibold text-amber-950">Serveur de test : SMS et paiements simulés</div>
    @endif

    {{-- En-tête --}}
    <header class="sticky top-0 z-30 bg-forest-800 text-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="text-xl font-bold tracking-tight sm:text-2xl">Loyer<span class="text-lime-300">Pro</span></a>
            <nav class="hidden items-center gap-8 font-medium text-forest-100 md:flex">
                <a href="#comment" class="hover:text-white">Comment ça marche</a>
                <a href="#diaspora" class="hover:text-white">Depuis l'étranger</a>
                <a href="#tarifs" class="hover:text-white">Tarifs</a>
            </nav>
            <div class="flex items-center gap-1 sm:gap-3">
                <a href="{{ route('login') }}" class="px-2 py-2.5 text-sm font-semibold hover:text-lime-300 sm:text-base">Connexion</a>
                <a href="{{ route('register') }}" class="rounded-lg bg-lime-300 px-3 py-2.5 text-sm font-semibold text-forest-900 hover:bg-lime-200 sm:px-4 sm:text-base">S'inscrire</a>
            </div>
        </div>
    </header>

    <main>
        {{-- Haut de page : la promesse, et la liste des loyers du mois --}}
        <section class="bg-forest-800 text-white">
            <div class="mx-auto grid max-w-6xl gap-12 px-4 pb-14 pt-12 sm:px-6 lg:grid-cols-[1fr_1.05fr] lg:items-center lg:gap-16 lg:pb-24 lg:pt-20">
                <div>
                    <h1 class="text-balance text-4xl font-semibold leading-[1.1] tracking-tight sm:text-5xl lg:text-[3.5rem]">
                        Encaissez vos loyers sans courir après vos locataires
                    </h1>
                    <p class="mt-6 max-w-lg text-lg leading-relaxed text-forest-100">
                        Le locataire paie par Mobile Money, directement sur votre compte.
                        Il reçoit sa quittance sur WhatsApp. Vous voyez tout de suite qui a payé et qui est en retard.
                    </p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-lg bg-lime-300 px-5 py-4 text-lg font-semibold text-forest-900 hover:bg-lime-200">Créer mon compte gratuit</a>
                        <a href="#comment" class="inline-flex items-center justify-center rounded-lg px-5 py-4 text-lg font-semibold ring-1 ring-inset ring-forest-400 hover:bg-forest-700">Comment ça marche</a>
                    </div>
                    <p class="mt-5 text-forest-200">Gratuit jusqu'à {{ $freeUnits }} logements, sans carte bancaire.</p>
                </div>

                <figure>
                    <div class="overflow-hidden rounded-xl bg-white text-forest-900">
                        <div class="flex items-end justify-between gap-4 px-5 pb-4 pt-5 sm:px-6">
                            <div>
                                <p class="text-lg font-semibold">Maison Akpakpa</p>
                                <p class="text-forest-500">Loyers {{ $ofMonth }}</p>
                            </div>
                            <p class="text-right"><span class="block text-xl font-semibold tabular-nums text-paid-dark sm:text-2xl">{{ $fcfa($collected) }} F</span><span class="whitespace-nowrap text-sm text-forest-500">reçus sur {{ $fcfa($expected) }} F</span></p>
                        </div>
                        <ul class="divide-y divide-forest-100 border-t border-forest-100">
                            @foreach ($rows as [$name, $unit, $amount, $status])
                                @php($paid = $status === \App\Enums\DueStatus::Paid)
                                <li @class(['flex items-center gap-3 px-5 py-4 sm:px-6', 'bg-late-soft' => ! $paid])>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold">{{ $name }}</p>
                                        <p class="text-sm text-forest-500">{{ $unit }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-semibold tabular-nums">{{ $fcfa($amount) }} F</p>
                                        <p @class(['flex items-center justify-end gap-1 text-sm font-semibold', 'text-paid-dark' => $paid, 'text-late-dark' => ! $paid])>
                                            <x-ui.icon :name="$paid ? 'check' : 'clock'" class="h-4 w-4" /> {{ $status->label() }}
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <figcaption class="mt-3 text-sm text-forest-200">Exemple d'une maison de 4 logements suivie dans LoyerPro.</figcaption>
                </figure>
            </div>
        </section>

        {{-- Comment ça marche : les étapes, et ce que le locataire reçoit vraiment (textes de config/whatsapp.php) --}}
        <section id="comment" class="scroll-mt-16">
            <div class="mx-auto grid max-w-6xl gap-12 px-4 py-20 sm:px-6 lg:grid-cols-[1.05fr_1fr] lg:gap-20 lg:py-28">
                <div>
                    <h2 class="text-balance text-3xl font-semibold tracking-tight sm:text-4xl">Du rappel à la quittance, tout passe par WhatsApp</h2>
                    <ol class="mt-10 space-y-9">
                        @foreach ([
                            ['Vous ajoutez vos logements', 'Le nom de la maison, les locataires et le montant du loyer. Vous le faites une seule fois.'],
                            ['Le locataire reçoit un rappel', 'Le message arrive 3 jours avant la date, avec un lien pour payer. Il n\'a rien à installer et pas de compte à créer.'],
                            ['L\'argent arrive chez vous', 'Par Mobile Money, sur votre numéro. S\'il paie en espèces, vous le notez vous-même.'],
                            ['La quittance part toute seule', 'Dès que le paiement est confirmé, le locataire la reçoit en PDF. Vous n\'avez rien à écrire.'],
                        ] as $i => [$title, $text])
                            <li class="flex gap-5">
                                <span class="w-7 shrink-0 text-3xl font-semibold leading-none tabular-nums text-lime-400" aria-hidden="true">{{ $i + 1 }}</span>
                                <div>
                                    <h3 class="text-xl font-semibold">{{ $title }}</h3>
                                    <p class="mt-1.5 max-w-md text-lg leading-relaxed text-forest-600">{{ $text }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <figure class="lg:pt-2">
                    <div class="overflow-hidden rounded-xl bg-cream-dark">
                        <div class="flex items-center gap-3 bg-forest-700 px-5 py-3.5 text-white">
                            <x-ui.icon name="chat" class="h-6 w-6" />
                            <p class="font-semibold">WhatsApp de Koffi, locataire</p>
                        </div>
                        <div class="space-y-3 p-4 sm:p-6">
                            <p class="text-center text-sm text-forest-600">2 {{ $month->translatedFormat('F') }}</p>
                            <div class="max-w-[90%] rounded-lg rounded-tl-none bg-white p-3.5">
                                <p class="leading-relaxed">Bonjour Koffi, votre loyer {{ $ofMonth }} (35 000 F) est à payer le 5. Payer ici :</p>
                                <p class="mt-2 flex items-center gap-2 font-semibold text-forest-500 underline underline-offset-4"><x-ui.icon name="link" /> Payer mon loyer</p>
                            </div>
                            <p class="pt-2 text-center text-sm text-forest-600">5 {{ $month->translatedFormat('F') }}</p>
                            <div class="max-w-[90%] rounded-lg rounded-tl-none bg-white p-3.5">
                                <p class="leading-relaxed">Merci Koffi ! Paiement de 35 000 F reçu pour le loyer {{ $ofMonth }}. Votre quittance est jointe.</p>
                                {{-- Quittance, mêmes lignes que le PDF envoyé --}}
                                <div class="mt-3 border border-forest-200 p-4">
                                    <p class="text-lg font-semibold">Quittance de loyer</p>
                                    <dl class="mt-2 divide-y divide-forest-100 text-sm">
                                        @foreach (['Locataire' => 'Koffi Agbo', 'Logement' => 'Chambre 1, Maison Akpakpa', 'Mois' => ucfirst($monthName), 'Montant reçu' => '35 000 FCFA'] as $label => $value)
                                            <div class="flex justify-between gap-4 py-2"><dt class="shrink-0 text-forest-500">{{ $label }}</dt><dd class="text-right font-semibold">{{ $value }}</dd></div>
                                        @endforeach
                                    </dl>
                                    <p class="mt-3 border-2 border-paid-dark py-2 text-center font-semibold text-paid-dark">Loyer payé</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <figcaption class="mt-3 text-sm text-forest-500">Les rappels automatiques commencent avec l'offre Essentiel.</figcaption>
                </figure>
            </div>
        </section>

        {{-- L'argent ne passe pas par LoyerPro --}}
        <section class="bg-lime-300 text-forest-900">
            <div class="mx-auto grid max-w-6xl gap-5 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:items-center lg:gap-16 lg:py-20">
                <h2 class="text-balance text-3xl font-semibold tracking-tight sm:text-4xl lg:text-5xl">Votre argent ne passe jamais par nous</h2>
                <p class="text-lg leading-relaxed">
                    Le locataire paie sur votre numéro MTN ou Moov, ou sur votre compte FedaPay ou KKiaPay.
                    LoyerPro suit les paiements et envoie les messages, et ne prend aucune commission sur vos loyers.
                </p>
            </div>
        </section>

        {{-- Depuis l'étranger --}}
        <section id="diaspora" class="scroll-mt-16">
            <div class="mx-auto grid max-w-6xl gap-12 px-4 py-20 sm:px-6 lg:grid-cols-2 lg:gap-20 lg:py-28">
                <div>
                    <h2 class="text-balance text-3xl font-semibold tracking-tight sm:text-4xl">Vous vivez à l'étranger ? Suivez vos maisons comme si vous étiez sur place</h2>
                    <p class="mt-5 max-w-lg text-lg leading-relaxed text-forest-600">
                        Inscrivez-vous avec votre numéro de France, du Canada ou d'ailleurs.
                        Plus besoin d'appeler la famille pour savoir si le loyer est tombé.
                    </p>
                    <a href="{{ route('register') }}" class="mt-8 inline-flex items-center justify-center rounded-lg bg-forest-800 px-6 py-4 text-lg font-semibold text-white hover:bg-forest-700">Créer mon compte gratuit</a>
                </div>
                <ul class="space-y-8">
                    @foreach ([
                        ['phone', 'Chaque paiement sur votre téléphone', 'Vous voyez le nom, le montant et ce qu\'il reste à payer.'],
                        ['users', 'Une personne de confiance sur place', 'Elle encaisse les espèces et les note. Vous voyez tout ce qu\'elle fait.'],
                        ['chart', 'Un résumé à la fin du mois', 'Vous recevez sur WhatsApp le total encaissé et la liste des retards.'],
                        ['download', 'Vos comptes en PDF ou Excel', 'Pour les impôts, pour la banque ou pour la famille.'],
                    ] as [$icon, $title, $text])
                        <li class="flex gap-5">
                            <x-ui.icon :name="$icon" class="mt-0.5 h-8 w-8 text-forest-800" stroke-width="1.5" />
                            <div>
                                <h3 class="text-xl font-semibold">{{ $title }}</h3>
                                <p class="mt-1 text-lg leading-relaxed text-forest-600">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                    <li class="text-forest-500">La personne sur place, le résumé et les fichiers PDF ou Excel sont dans l'offre Pro.</li>
                </ul>
            </div>
        </section>

        {{-- Tarifs --}}
        <section id="tarifs" class="scroll-mt-16 bg-cream">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6 lg:py-28">
                <h2 class="text-3xl font-semibold tracking-tight sm:text-4xl">Tarifs</h2>
                <p class="mt-4 max-w-2xl text-lg leading-relaxed text-forest-600">
                    Un prix fixe par mois, sans engagement. Si vous payez à l'année, 2 mois sont offerts.
                    Mobile Money et espèces sont compris dans toutes les offres.
                </p>

                <div class="mt-10 grid overflow-hidden rounded-xl border border-forest-200 bg-white lg:grid-cols-4">
                    @foreach ($offers as $key => $card)
                        @php($best = $key === $recommended)
                        @php($label = \App\Enums\SubscriptionPlan::from($key)->label())
                        <div @class(['flex flex-col border-forest-200 p-6 max-lg:not-first:border-t lg:not-first:border-l', 'bg-forest-800 text-white' => $best])>
                            <p @class(['text-sm font-semibold text-lime-300 lg:min-h-6', 'max-lg:hidden' => ! $best])>{{ $best ? 'Le meilleur choix' : '' }}</p>
                            <h3 class="text-xl font-semibold">{{ $label }}</h3>
                            <p @class(['mt-1 lg:min-h-12', 'text-forest-100' => $best, 'text-forest-600' => ! $best])>{{ $card['tagline'] }}</p>
                            <p class="mt-5 whitespace-nowrap text-3xl font-semibold tabular-nums">{{ $fcfa($pricing[$key] ?? 0) }} F <span @class(['text-base font-normal', 'text-forest-100' => $best, 'text-forest-600' => ! $best])>par mois</span></p>
                            <a href="{{ route('register') }}" @class(['mt-5 flex items-center justify-center rounded-lg px-4 py-3.5 font-semibold', 'bg-lime-300 text-forest-900 hover:bg-lime-200' => $best, 'ring-1 ring-inset ring-forest-300 hover:bg-forest-50' => ! $best])>{{ isset($pricing[$key]) ? 'Choisir '.$label : 'Commencer' }}</a>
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

        {{-- Questions --}}
        <section class="mx-auto grid max-w-6xl gap-8 px-4 py-20 sm:px-6 lg:grid-cols-[1fr_2fr] lg:gap-16 lg:py-28">
            <h2 class="text-balance text-3xl font-semibold tracking-tight sm:text-4xl">Les questions qu'on nous pose</h2>
            <div class="divide-y divide-forest-200 border-y border-forest-200">
                @foreach ([
                    ['Mon locataire doit-il installer une application ?', 'Non. Il reçoit un message WhatsApp avec un lien. Il ouvre le lien et paie par Mobile Money.'],
                    ['Est-ce que LoyerPro garde mon argent ?', 'Non, jamais. L\'argent va sur votre numéro Mobile Money, ou sur votre compte FedaPay ou KKiaPay.'],
                    ['Et si mon locataire paie en espèces ?', 'Vous notez le paiement dans LoyerPro, ou votre gestionnaire le fait. Le locataire reçoit quand même sa quittance.'],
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

    {{-- Dernier appel et pied de page --}}
    <footer class="bg-forest-800 text-white">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex flex-col gap-8 py-16 lg:flex-row lg:items-center lg:justify-between lg:py-20">
                <div>
                    <h2 class="text-balance text-3xl font-semibold tracking-tight sm:text-4xl">Commencez avec votre prochain loyer</h2>
                    <p class="mt-3 text-lg text-forest-100">Il vous faut seulement votre numéro de téléphone.</p>
                </div>
                <a href="{{ route('register') }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-lime-300 px-6 py-4 text-lg font-semibold text-forest-900 hover:bg-lime-200">Créer mon compte gratuit</a>
            </div>
            <div class="flex flex-col gap-4 border-t border-forest-600 py-8 text-forest-200 sm:flex-row sm:items-center sm:justify-between">
                <p>© {{ now()->year }} LoyerPro, Bénin</p>
                <div class="flex gap-6">
                    <a href="#tarifs" class="hover:text-white">Tarifs</a>
                    <a href="{{ route('login') }}" class="hover:text-white">Connexion</a>
                    <a href="{{ route('register') }}" class="hover:text-white">S'inscrire</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
