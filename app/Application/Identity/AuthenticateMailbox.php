<?php

namespace App\Application\Identity;

use App\Application\Mail\LiveMailbox;
use App\Contracts\Credentials\CredentialVault;
use App\Contracts\Credentials\MailboxAuthenticator;
use App\Contracts\Providers\ProfileRegistry;
use App\Domain\Identity\AccountContext;
use App\Domain\Identity\AccountStatus;
use App\Domain\Identity\Credential;
use App\Models\MailAccount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AuthenticateMailbox
{
    public function __construct(private ProfileRegistry $profiles, private MailboxAuthenticator $authenticator, private CredentialVault $vault) {}

    public function handle(Request $request): void
    {
        $submittedEmail = $request->string('email')->toString();
        $separator = strrpos($submittedEmail, '@');
        $email = substr($submittedEmail, 0, $separator).strtolower(substr($submittedEmail, $separator));
        $profile = $this->profiles->forAddress($email);
        $credential = new Credential('password', $request->string('password')->toString(), now()->addSeconds(config('webmail.credentials.session_ttl_seconds'))->toDateTimeImmutable());
        $verified = $this->authenticator->authenticate($profile, $email, $credential);
        if ($verified->profileKey !== $profile->key || $verified->remoteLogin !== $email || strtolower($verified->displayAddress) !== strtolower($email)) {
            throw ValidationException::withMessages(['email' => 'The mail server returned a different mailbox identity.']);
        }
        [$user, $account] = DB::transaction(function () use ($email, $profile, $verified): array {
            $identity = ServerIdentity::mailbox($email, $profile);
            $existingAccount = MailAccount::query()->where('profile_key', $profile->key)
                ->where('remote_login', $email)->where('server_fingerprint', ServerIdentity::fingerprint($profile))
                ->lockForUpdate()->get()->first(fn (MailAccount $account): bool => $account->remote_login === $email);
            if ($existingAccount) {
                $owner = $existingAccount->user()->lockForUpdate()->firstOrFail();
                if ($owner->mailbox_identity === null && $owner->email === $email
                    && ! $owner->mailAccounts()->whereKeyNot($existingAccount->id)->exists()) {
                    $owner->update(['mailbox_identity' => $identity]);
                }
                if ($owner->mailbox_identity === null || ! hash_equals($identity, $owner->mailbox_identity)) {
                    throw ValidationException::withMessages(['email' => 'This mailbox needs an account migration. Contact your administrator.']);
                }
            }
            $user = User::query()->firstOrCreate(['mailbox_identity' => $identity], ['email' => $email, 'name' => $email, 'password' => Str::random(64)]);
            $account = $user->mailAccounts()->firstOrCreate(['profile_key' => $profile->key, 'remote_login' => $email, 'server_fingerprint' => ServerIdentity::fingerprint($profile)],
                ['display_address' => $email, 'auth_type' => 'password', 'status' => AccountStatus::Connected]);
            $account->update(['status' => AccountStatus::Connected, 'capabilities' => $verified->capabilities->values(), 'capabilities_checked_at' => now()]);

            return [$user, $account];
        });
        $this->vault->put(new AccountContext($account->id, $user->id, $profile->key, $email, $verified->capabilities), $credential);
        Auth::guard('web')->login($user);
        $request->session()->put('webmail.account_id', $account->id);
        $request->session()->put('webmail.server_policy', ServerIdentity::policyFingerprint());
        try {
            $quota = app(LiveMailbox::class)->quota(new AccountContext($account->id, $user->id, $profile->key, $email, $verified->capabilities));
        } catch (\Throwable) {
            $quota = ['supported' => false, 'reason' => 'Storage usage could not be retrieved at sign-in. Sign in again to retry.'];
        }
        $request->session()->put('webmail.quota', [$account->id => $quota]);
    }
}
