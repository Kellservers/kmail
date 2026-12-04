<?php

namespace App\Http\Middleware;

use App\Application\Identity\ServerIdentity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureMailboxSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! hash_equals(ServerIdentity::policyFingerprint(), (string) $request->session()->get('webmail.server_policy', ''))) {
            Auth::guard('web')->logout();
            $request->session()->forget('webmail');
            $request->session()->regenerate();
            $request->session()->regenerateToken();
            if ($request->expectsJson() || $request->is('mail/accounts', 'mail/accounts/*')) {
                abort(401);
            }

            return redirect()->route('mail.sign-in')->with('warning', 'The mail server settings changed. Please sign in again.');
        }

        return $next($request);
    }
}
