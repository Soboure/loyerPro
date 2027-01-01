<!DOCTYPE html>
<html lang="fr" data-theme="{{ \App\Support\Theme::current() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paiement simulé</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-gray-100 p-6">
    <div class="mx-auto max-w-sm rounded-2xl bg-white p-6 shadow">
        <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-amber-600">Mode test · aucun argent réel</p>
        <h1 class="mb-4 text-xl font-semibold">Passerelle Mobile Money simulée</h1>
        <p class="text-sm text-gray-600">{{ $transaction['description'] }}</p>
        <p class="my-4 text-3xl font-bold">{{ \App\Support\Format::amount($transaction['amount']) }} F</p>
        <form method="POST" action="{{ route('fake-gateway.complete', $reference) }}" class="space-y-3">
            @csrf
            <button name="approve" value="1" class="w-full rounded-xl bg-action py-3 text-lg font-semibold text-on-action">✔ Simuler un paiement réussi</button>
            <button name="approve" value="0" class="w-full rounded-xl bg-white py-3 font-semibold text-late-dark ring-1 ring-red-300">✖ Simuler un refus</button>
        </form>
    </div>
</body>
</html>
