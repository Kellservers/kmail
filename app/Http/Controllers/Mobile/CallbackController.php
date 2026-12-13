<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CallbackController extends Controller
{
    public function show(Request $request, string $platform): Response
    {
        abort_unless(in_array($platform, ['ios', 'android'], true) && $request->getSchemeAndHttpHost() === config('mobile.callback_origin'), 404);

        $parameters = $request->only(['code', 'state', 'iss', 'error', 'error_description', 'error_uri']);
        $hasCallback = is_string($parameters['state'] ?? null) && $parameters['state'] !== ''
            && is_string($parameters['iss'] ?? null) && $parameters['iss'] !== ''
            && (isset($parameters['code']) xor isset($parameters['error']))
            && collect($parameters)->every(fn ($value): bool => is_string($value) && strlen($value) <= 16384);
        $appUrl = null;
        if ($hasCallback) {
            $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
            $callback = config('mobile.callback_origin').config('mobile.clients.'.$platform.'.path');
            $appUrl = $platform === 'android'
                ? 'intent://'.parse_url($callback, PHP_URL_HOST).parse_url($callback, PHP_URL_PATH).'?'.$query.'#Intent;scheme=https;package=com.kellservers.kmail;end'
                : $callback.'?'.$query;
        }

        return response()->view('auth.mobile-callback', ['platform' => $platform, 'appUrl' => $appUrl])
            ->header('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'")
            ->header('X-Frame-Options', 'DENY');
    }
}
