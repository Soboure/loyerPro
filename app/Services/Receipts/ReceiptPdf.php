<?php

namespace App\Services\Receipts;

use App\Models\Receipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Quittance PDF numérotée. Générée une fois puis stockée (disque RECEIPTS_DISK),
 * régénérée si le fichier a disparu.
 */
class ReceiptPdf
{
    public function path(Receipt $receipt): string
    {
        $disk = Storage::disk(config('payments.receipts_disk'));

        if ($receipt->pdf_path && $disk->exists($receipt->pdf_path)) {
            return $receipt->pdf_path;
        }

        // Sans filtre par propriétaire : l'accès est déjà vérifié (lien signé ou quittance visible par l'utilisateur).
        $all = fn ($q) => $q->withoutGlobalScopes();
        $receipt->loadMissing([
            'owner',
            'payment' => $all,
            'payment.due' => $all,
            'payment.due.lease' => $all,
            'payment.due.lease.tenant' => $all,
            'payment.due.lease.unit' => $all,
            'payment.due.lease.unit.property' => $all,
        ]);

        $pdf = Pdf::loadView('pdf.receipt', ['receipt' => $receipt])->setPaper('a5');
        $path = "receipts/{$receipt->owner_id}/{$receipt->number}.pdf";
        $disk->put($path, $pdf->output());

        $receipt->forceFill(['pdf_path' => $path])->saveQuietly();

        return $path;
    }

    public function contents(Receipt $receipt): string
    {
        return Storage::disk(config('payments.receipts_disk'))->get($this->path($receipt));
    }
}
