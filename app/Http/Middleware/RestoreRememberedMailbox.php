<?php

namespace App\Http\Middleware;

use App\Application\Accounts\ResolveAccount;
use App\Application\Identity\AuthenticateMailbox;
use App\Application\Identity\RememberMailbox;
use App\Contracts\Credentials\CredentialVault;
use App\Domain\Identity\AccountStatus;
use App\Exceptions\CredentialUnavailable;
use App\Exceptions\MailUnavailable;
use App\Models\MailAccount;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class RestoreRememberedMailbox
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('mail', 'mail/*') || ($request->isMethod('POST') && $request->is('mail/sign-in'))) {
            return $next($request);
        }
        $remember = app(RememberMailbox::class);
        $record = $remember->retrieve($request);
        if (! $record) {
            return $next($request);
        }
        $user = Auth::guard('web')->user();
        if ($user && ($user->id !== $record['user_id'] || $request->session()->get('webmail.account_id') !== $record['account_id'])) {
            return $next($request);
        }
        $account = MailAccount::query()->whereKey($record['account_id'])->where('user_id', $record['user_id'])->where('status', AccountStatus::Connected->value)->first();
        if (! $account) {
            $remember->forget($request);

            return $next($request);
        }
        if ($user) {
            try {
                app(CredentialVault::class)->get(app(ResolveAccount::class)->handle($user, $account->id));

                return $next($request);
            } catch (CredentialUnavailable) {
                // Renew expired session credentials through remote authentication below.
            }
        }
        $login = Request::create('/mail/sign-in', 'POST', ['email' => $record['email'], 'password' => $record['password']]);
        $login->setLaravelSession($request->session());
        try {
            app(AuthenticateMailbox::class)->handle($login);
            $request->session()->regenerate();
        } catch (CredentialUnavailable|ValidationException) {
            $remember->forget($request);
            Auth::guard('web')->logout();
            $request->session()->forget('webmail');
            $request->session()->regenerate();
        } catch (MailUnavailable) {
            abort(503, 'The mail server is unavailable. Please try again shortly.');
        }

        return $next($request);
    }
}
