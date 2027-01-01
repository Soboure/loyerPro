<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Services\Receipts\ReceiptPdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

/** Affiche le PDF d'un reçu, pour le propriétaire connecté ou pour le locataire (lien signé). */
class ReceiptController extends Controller
{
    /** Propriétaire / gestionnaire connecté (global scope = isolation). */
    public function show(Receipt $receipt, ReceiptPdf $pdf): Response
    {
        return $this->pdfResponse($receipt, $pdf);
    }

    /** Locataire, sans compte : lien signé envoyé sur WhatsApp. */
    public function public(int $receipt, ReceiptPdf $pdf): Response
    {
        return $this->pdfResponse(Receipt::withoutGlobalScopes()->findOrFail($receipt), $pdf);
    }

    public static function publicUrl(Receipt $receipt): string
    {
        return URL::signedRoute('receipts.public', ['receipt' => $receipt->id]);
    }

    private function pdfResponse(Receipt $receipt, ReceiptPdf $pdf): Response
    {
        return response($pdf->contents($receipt), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="recu-'.$receipt->number.'.pdf"',
        ]);
    }
}
