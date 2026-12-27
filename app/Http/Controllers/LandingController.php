<?php

namespace App\Http\Controllers;

use App\Services\Billing\Plans;
use Illuminate\Support\Facades\Auth;

/** Page d'accueil publique (landing). Les prix viennent de la grille Plans pour rester à jour. */
class LandingController extends Controller
{
    public function __invoke()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('landing', [
            'freeUnits' => Plans::FREE_UNITS,
            'pricing' => Plans::PRICING,
            'cards' => Plans::CARDS,
            'recommended' => Plans::RECOMMENDED,
        ]);
    }
}
