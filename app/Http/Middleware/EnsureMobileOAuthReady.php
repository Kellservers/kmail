<?php

namespace App\Http\Middleware;

use App\Application\Mobile\MobileInstallation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMobileOAuthReady
{
    public function __construct(private MobileInstallation $installation) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->installation->issuer();
        abort_unless($this->installation->ready(), 503, 'Mobile OAuth setup is incomplete.');
        abort_unless($request->isSecure() || app()->environment('local', 'testing'), 400, 'HTTPS is required.');

        return $next($request);
    }
}
