<?php

namespace App\Http\Middleware;

use App\Application\Installation\InstallationStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToInstallation
{
    public function __construct(private InstallationStatus $installation) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('install', 'install/*')
            || ($this->installation->installed() && ($request->is('admin', 'admin/*') || $this->installation->serverConfigured()))) {
            return $next($request);
        }
        if ($request->expectsJson() || $request->is('api/*', 'mail/accounts', 'mail/accounts/*')) {
            return response()->json(['message' => 'Complete Kmail installation before using the application.', 'redirect' => route('install.show')], 503)
                ->header('Cache-Control', 'no-store, private');
        }

        return redirect()->route('install.show', status: $request->isMethod('GET') ? 302 : 303)
            ->header('Cache-Control', 'no-store, private');
    }
}
