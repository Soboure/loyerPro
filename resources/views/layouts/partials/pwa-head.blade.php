{{--
    Application installable (PWA) : couleurs de la barre du téléphone, icônes et manifest.
    $bar : couleur de la barre d'état ('header' = marine de l'en-tête, 'background' = fond sable).
    $installable : false sur les pages des locataires (paiement), qui n'ont pas à installer l'app du propriétaire.
--}}
@php($palette = \App\Support\Theme::current())
<meta name="theme-color" content="{{ \App\Support\Theme::color($bar ?? 'header') }}">
<meta name="color-scheme" content="light">
<meta name="format-detection" content="telephone=no">
<link rel="icon" href="/icons/{{ $palette }}/icon.svg" type="image/svg+xml">
<link rel="icon" href="/icons/{{ $palette }}/favicon-32.png" sizes="32x32" type="image/png">
<link rel="apple-touch-icon" href="/icons/{{ $palette }}/apple-touch-icon.png">
@if ($installable ?? true)
    {{-- Adresse relative : toujours en https derrière un hébergeur (Laravel Cloud, tunnel), sinon le navigateur refuse le manifest. --}}
    <link rel="manifest" href="/manifest.webmanifest?t={{ $palette }}">
    <meta name="application-name" content="{{ config('app.name') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
@endif
