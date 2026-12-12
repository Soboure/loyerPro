<?php

namespace App\Http\Middleware;

use App\Support\Theme;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * ?palette=ocre|marine|vert : change la palette pour ce navigateur (cookie 1 an) ; ?palette=defaut l'efface.
 */
class ApplyTheme
{
    public function handle(Request $request, Closure $next): Response
    {
        $asked = $request->query('palette');

        if (is_string($asked)) {
            if (Theme::isValid($asked)) {
                Cookie::queue(Theme::COOKIE, $asked, 60 * 24 * 365);
                Theme::setOverride($asked);
            } else {
                Cookie::queue(Cookie::forget(Theme::COOKIE));
                Theme::setOverride(null);
            }
        } else {
            Theme::setOverride($request->cookie(Theme::COOKIE));
        }

        return $next($request);
    }
}
