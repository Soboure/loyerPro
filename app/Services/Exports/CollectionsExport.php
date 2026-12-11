<?php

namespace App\Services\Exports;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Export des encaissements confirmés d'un mois (date de paiement), en Excel ou PDF.
 * Le global scope limite automatiquement aux données visibles par l'utilisateur.
 */
class CollectionsExport
{
    public const HEADERS = ['Date', 'Locataire', 'Logement', 'Bien', 'Loyer de', 'Mode', 'Référence', 'Montant (F)', 'Quittance'];

    /** @return Collection<int, array<int, string|int>> */
    public function rows(CarbonImmutable $month): Collection
    {
        return Payment::with(['due.lease.tenant', 'due.lease.unit.property', 'receipt'])
            ->where('status', PaymentStatus::Confirmed)
            ->whereBetween('paid_at', [$month->startOfMonth(), $month->endOfMonth()])
            ->orderBy('paid_at')->orderBy('id')
            ->get()
            ->map(fn (Payment $p) => [
                $p->paid_at->format('d/m/Y'),
                $p->due->lease->tenant->name,
                $p->due->lease->unit->label,
                $p->due->lease->unit->property->name,
                ucfirst(CarbonImmutable::createFromFormat('!Y-m', $p->due->period)->translatedFormat('F Y')),
                $p->method->label(),
                (string) $p->provider_ref,
                (int) $p->amount,
                (string) $p->receipt?->number,
            ]);
    }

    public function xlsx(CarbonImmutable $month): string
    {
        $rows = $this->rows($month);
        $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValuesWithStyle(self::HEADERS, new Style(fontBold: true, backgroundColor: 'D1FAE5')));
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->addRow(Row::fromValuesWithStyle(['Total', '', '', '', '', '', '', (int) $rows->sum(7), ''], new Style(fontBold: true)));
        $writer->close();

        return $path;
    }

    public function pdf(CarbonImmutable $month, string $ownerName): string
    {
        $rows = $this->rows($month);

        return Pdf::loadView('pdf.collections', [
            'rows' => $rows,
            'total' => (int) $rows->sum(7),
            'month' => ucfirst($month->translatedFormat('F Y')),
            'ownerName' => $ownerName,
            'headers' => self::HEADERS,
        ])->setPaper('a4', 'landscape')->output();
    }
}
