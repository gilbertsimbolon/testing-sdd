<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The inbox serves HTML and JSON from the same URL. Without these headers a
 * browser or proxy could show a cached JSON payload as the page on a back
 * navigation.
 */
class PreventJsonResponseCaching
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Vary', 'X-Requested-With, Accept');

        return $response;
    }
}
