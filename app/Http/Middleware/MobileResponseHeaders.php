<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MobileResponseHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! $request->is('api/mobile/*', 'api/push/*', 'oauth/*', '.well-known/*', 'mail/security/mobile-devices*')) {
            return $response;
        }
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        if ($response->getStatusCode() === 401 && $request->is('api/mobile/*')) {
            $response->headers->set('WWW-Authenticate', 'Bearer error="invalid_token"');
        }

        return $response;
    }
}
