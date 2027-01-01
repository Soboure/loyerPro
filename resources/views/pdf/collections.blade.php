@php($tc = config('theme.palettes.'.\App\Support\Theme::current()))
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Encaissements {{ $month }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        h1 { font-size: 16px; margin: 0 0 4px; color: {{ $tc['primary'] }}; }
        .muted { color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th { background: {{ $tc['accent'] }}; text-align: left; padding: 5px 4px; }
        td { padding: 5px 4px; border-bottom: 1px solid #eee; }
        .r { text-align: right; }
        tfoot td { font-weight: bold; border-top: 2px solid {{ $tc['primary'] }}; }
        .foot { margin-top: 18px; font-size: 8px; color: #888; text-align: center; }
    </style>
</head>
<body>
    <h1>Encaissements · {{ $month }}</h1>
    <div class="muted">{{ $ownerName }} · édité le {{ now()->format('d/m/Y H:i') }}</div>
    <table>
        <thead><tr>@foreach ($headers as $i => $h)<th class="{{ $i === 7 ? 'r' : '' }}">{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $i => $cell)<td class="{{ $i === 7 ? 'r' : '' }}">{{ $i === 7 ? \App\Support\Format::amount($cell) : $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="9" class="muted">Aucun encaissement ce mois-ci.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="7">Total</td><td class="r">{{ \App\Support\Format::amount($total) }} F</td><td></td></tr></tfoot>
    </table>
    <div class="foot">Généré avec LoyerPro</div>
</body>
</html>
