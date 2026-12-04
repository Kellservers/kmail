<?php

namespace App\Http\Middleware;

use App\Application\Installation\InstallationStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebmailInstalled
{
    public function __construct(private InstallationStatus $installation) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->installation->installed(), 503, 'Kmail installation is not complete.');

        return $next($request);
    }
}
