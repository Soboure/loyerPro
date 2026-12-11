<div class="mx-auto max-w-xl space-y-6">
    <h1 class="text-2xl font-semibold">📊 Exports des encaissements</h1>

    <div class="space-y-5 rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
        <x-ui.select label="Mois" name="month" :options="$months" live />

        <div class="rounded-xl bg-gray-50 p-4 text-center">
            <p class="text-3xl font-bold">{{ number_format($total, 0, ',', ' ') }} F</p>
            <p class="text-sm text-gray-500">{{ $count }} paiement(s) encaissé(s)</p>
        </div>

        @if ($locked)
            <x-ui.plan-lock plan="Essentiel" />
        @else
        <div class="grid gap-3 sm:grid-cols-2">
            <a href="{{ route('exports.collections', ['format' => 'excel', 'mois' => $month]) }}" class="flex items-center justify-center gap-2 rounded-2xl bg-emerald-700 px-5 py-4 text-lg font-semibold text-white shadow hover:bg-emerald-800">📗 Excel</a>
            <a href="{{ route('exports.collections', ['format' => 'pdf', 'mois' => $month]) }}" class="flex items-center justify-center gap-2 rounded-2xl bg-white px-5 py-4 text-lg font-semibold text-emerald-800 shadow ring-2 ring-emerald-700">📄 PDF</a>
        </div>
        @endif
    </div>
</div>
