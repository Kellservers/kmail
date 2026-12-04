<?php

namespace App\Http\Middleware;

use App\Application\Installation\InstallationStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeInstallation
{
    public function __construct(private InstallationStatus $installation) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->installation->installed() && ! ($request->routeIs('install.complete') && $request->session()->get('installation_completed'))) {
            if ($request->routeIs('install.show') && ! $this->installation->serverConfigured()) {
                return response()->view('install.configuration-unavailable', status: 503)
                    ->header('Cache-Control', 'no-store, private');
            }
            abort(404);
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
