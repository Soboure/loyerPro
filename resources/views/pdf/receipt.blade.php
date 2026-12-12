@php
    $payment = $receipt->payment;
    $due = $payment->due;
    $lease = $due->lease;
    $month = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $due->period)->locale('fr')->translatedFormat('F Y');
    $f = fn ($n) => number_format($n, 0, ',', ' ').' FCFA';
@endphp
@php($tc = config('theme.palettes.'.\App\Support\Theme::current()))
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Quittance {{ $receipt->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 18px; margin: 0; color: {{ $tc['primary'] }}; }
        .muted { color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        td { padding: 6px 4px; border-bottom: 1px solid #eee; }
        td.r { text-align: right; font-weight: bold; }
        .total { font-size: 15px; color: {{ $tc['primary'] }}; }
        .stamp { margin-top: 18px; padding: 8px; background: {{ $tc['accent_soft'] }}; border: 2px solid {{ $tc['primary'] }}; color: {{ $tc['primary'] }}; text-align: center; font-weight: bold; font-size: 14px; }
        .foot { margin-top: 24px; font-size: 9px; color: #888; text-align: center; }
    </style>
</head>
<body>
    <table style="margin-top:0">
        <tr>
            <td style="border:0"><h1>Quittance de loyer</h1><span class="muted">N° {{ $receipt->number }}</span></td>
            <td style="border:0;text-align:right" class="muted">Émise le {{ $receipt->created_at->format('d/m/Y') }}</td>
        </tr>
    </table>

    <table>
        <tr><td class="muted">Propriétaire</td><td class="r">{{ $receipt->owner->name }}</td></tr>
        <tr><td class="muted">Locataire</td><td class="r">{{ $lease->tenant->name }} ({{ $lease->tenant->phone }})</td></tr>
        <tr><td class="muted">Logement</td><td class="r">{{ $lease->unit->label }} · {{ $lease->unit->property->name }}, {{ $lease->unit->property->city }}</td></tr>
        <tr><td class="muted">Mois</td><td class="r">{{ ucfirst($month) }}</td></tr>
        <tr><td class="muted">Loyer du mois</td><td class="r">{{ $f($due->amount) }}</td></tr>
        <tr><td class="muted">Mode de paiement</td><td class="r">{{ $payment->method->label() }}@if ($payment->provider_ref) · réf. {{ $payment->provider_ref }}@endif</td></tr>
        <tr><td class="muted">Date du paiement</td><td class="r">{{ ($payment->paid_at ?? $payment->created_at)->format('d/m/Y') }}</td></tr>
        <tr><td class="muted total">Montant reçu</td><td class="r total">{{ $f($payment->amount) }}</td></tr>
        <tr><td class="muted">Reste à payer pour ce mois</td><td class="r">{{ $f(max(0, $due->amount - $due->amount_paid)) }}</td></tr>
    </table>

    <div class="stamp">{{ $due->amount_paid >= $due->amount ? 'LOYER DE '.mb_strtoupper($month).' PAYÉ' : 'PAIEMENT PARTIEL REÇU' }}</div>

    <p class="foot">Généré avec LoyerPro · Ce document atteste du paiement reçu par le propriétaire.</p>
</body>
</html>
