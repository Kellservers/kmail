<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InstallationSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $driver = config('session.driver');
        $store = config('cache.default');
        if ($request->is('install', 'install/*') && $driver !== 'array') {
            config(['session.driver' => 'file', 'cache.default' => 'file']);
            app('session')->forgetDrivers();
            app()->forgetInstance('session.store');
        }
        try {
            return $next($request);
        } finally {
            config(['session.driver' => $driver, 'cache.default' => $store]);
            if ($request->is('install', 'install/*') && $driver !== 'array') {
                app('session')->forgetDrivers();
                app()->forgetInstance('session.store');
            }
        }
    }
}
