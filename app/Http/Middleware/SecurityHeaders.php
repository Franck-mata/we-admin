<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Ajoute les en-têtes de sécurité recommandés (Section 9 du plan).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), geolocation=(self)');

        // Content Security Policy autorisant les scripts et styles locaux et Bootstrap/icons
        $devSources = ! app()->isProduction() ? ' http://localhost:* http://127.0.0.1:* ws://localhost:* ws://127.0.0.1:* http://[::1]:* ws://[::1]:*' : '';

        $csp = "default-src 'self'{$devSources}; "
            ."script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net{$devSources}; "
            ."style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net{$devSources}; "
            ."img-src 'self' data: blob:{$devSources}; "
            ."font-src 'self' https://cdn.jsdelivr.net{$devSources}; "
            ."connect-src 'self' https://api.open-meteo.com{$devSources};";

        $response->headers->set('Content-Security-Policy', $csp);

        return $response;
    }
}
