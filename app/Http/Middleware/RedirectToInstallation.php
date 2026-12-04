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
        if ($request->is('install', 'install/*', 'admin', 'admin/*', 'design-system', 'design-system/*', 'mail/accounts', 'mail/accounts/*', 'api/*', '_boost/*')
            || $request->expectsJson() || $this->installation->serverConfigured()) {
            return $next($request);
        }

        return redirect()->route('install.show', status: $request->isMethod('GET') ? 302 : 303)
            ->header('Cache-Control', 'no-store, private');
    }
}
