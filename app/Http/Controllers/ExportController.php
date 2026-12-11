<?php

namespace App\Http\Controllers;

use App\Services\Billing\Plans;
use App\Services\Exports\CollectionsExport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function collections(Request $request, string $format, CollectionsExport $export): Response
    {
        $data = $request->validate(['mois' => ['nullable', 'date_format:Y-m']]);
        $month = isset($data['mois']) ? CarbonImmutable::createFromFormat('!Y-m', $data['mois']) : CarbonImmutable::today()->startOfMonth();

        if (class_exists(Plans::class)) {
            abort_unless(Plans::userHas($request->user(), 'exports'), 403, 'Les exports sont inclus à partir du plan Essentiel.');
        }

        $name = 'encaissements-'.$month->format('Y-m');

        return match ($format) {
            'excel' => response()->download($export->xlsx($month), "{$name}.xlsx")->deleteFileAfterSend(),
            'pdf' => response($export->pdf($month, $request->user()->name), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename=\"{$name}.pdf\"",
            ]),
            default => abort(404),
        };
    }
}
