<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\Response;

class AjaxFormResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->header('X-Kmail-Form') !== 'true' || ! $request->expectsJson() || ! $response instanceof RedirectResponse) {
            return $response;
        }

        $bags = $request->session()->get('errors');
        if ($bags instanceof ViewErrorBag && count($bags->getBags()) > 0) {
            $errors = [];
            foreach ($bags->getBags() as $bag) {
                $errors = array_merge($errors, $bag->getMessages());
            }
            $request->session()->forget(['errors', '_old_input']);

            return response()->json(['message' => 'Please check the submitted information.', 'errors' => $errors], 422);
        }

        return response()->json(['redirect' => $response->getTargetUrl()]);
    }
}
