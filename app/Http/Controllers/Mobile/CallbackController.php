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

        return response('<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Return to Kmail</title></head><body><main><h1>Return to Kmail</h1><p>Open the Kmail app to finish connecting your mailbox. If the sign-in did not complete, start again from the app.</p></main></body></html>')
            ->header('Content-Security-Policy', "default-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'")
            ->header('X-Frame-Options', 'DENY');
    }
}
