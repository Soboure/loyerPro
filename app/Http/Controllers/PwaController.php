<?php

namespace App\Http\Controllers;

use App\Support\Theme;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Application installable (PWA) : manifest aux couleurs de la palette active.
 * La palette est passée dans l'URL (?t=ocre) car le navigateur télécharge le manifest sans cookie.
 */
class PwaController extends Controller
{
    public function manifest(Request $request): JsonResponse
    {
        $theme = Theme::isValid($request->query('t')) ? $request->query('t') : Theme::current();
        $colors = config("theme.palettes.$theme");
        $icons = "/icons/$theme";

        return response()->json([
            'id' => '/',
            'name' => config('app.name').' · Gestion des loyers',
            'short_name' => config('app.name'),
            'description' => 'Encaissez vos loyers par Mobile Money, quittances et rappels WhatsApp.',
            'lang' => 'fr',
            'dir' => 'ltr',
            'start_url' => '/tableau-de-bord?source=app',
            'scope' => '/',
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'orientation' => 'portrait',
            'theme_color' => $colors['header'],
            'background_color' => $colors['background'],
            'categories' => ['business', 'finance', 'productivity'],
            'icons' => [
                ['src' => "$icons/icon-192.png", 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => "$icons/icon-512.png", 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => "$icons/maskable-192.png", 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'],
                ['src' => "$icons/maskable-512.png", 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
                ['src' => "$icons/icon.svg", 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'],
            ],
            'shortcuts' => [
                ['name' => 'Retardataires', 'short_name' => 'Retards', 'url' => '/tableau-de-bord?source=raccourci',
                    'icons' => [['src' => "$icons/icon-192.png", 'sizes' => '192x192']]],
                ['name' => 'Locataires', 'url' => '/locataires?source=raccourci',
                    'icons' => [['src' => "$icons/icon-192.png", 'sizes' => '192x192']]],
                ['name' => 'Mes biens', 'url' => '/biens?source=raccourci',
                    'icons' => [['src' => "$icons/icon-192.png", 'sizes' => '192x192']]],
            ],
        ], 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
