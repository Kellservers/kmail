<?php

namespace App\Http\Controllers\Auth;

use App\Application\Identity\RememberMailbox;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();
        $remember = app(RememberMailbox::class);
        if ($request->boolean('remember')) {
            $remember->remember($request);
        } else {
            $remember->forget($request);
        }

        $intended = $request->session()->pull('url.intended');
        $authorizationUrl = rtrim((string) config('app.url'), '/').'/oauth/authorize?';
        if (is_string($intended) && str_starts_with($intended, $authorizationUrl)) {
            return redirect()->to($intended);
        }

        return redirect()->route('mail.inbox')->with('success', 'Signed in successfully.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        app(RememberMailbox::class)->forget($request);
        Auth::guard('web')->logout();

        $request->session()->forget('webmail');
        $request->session()->regenerate();

        $request->session()->regenerateToken();

        return redirect()->route('mail.sign-in')->with('info', 'You have been logged out.');
    }
}
