<?php

namespace App\Console\Commands;

use App\Application\Accounts\ResolveAccount;
use App\Application\Identity\ServerIdentity;
use App\Application\Mail\LiveMailbox;
use App\Application\Mobile\FirebaseMessaging;
use App\Application\Mobile\MobileInstallation;
use App\Exceptions\CredentialUnavailable;
use App\Infrastructure\Credentials\MobileCredentialVault;
use App\Models\MobileGrant;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SendMobileNotifications extends Command
{
    protected $signature = 'mobile:notify {--limit=100 : Maximum device registrations to check}';

    protected $description = 'Poll opted-in mobile mailboxes and send private new-mail alerts';

    public function handle(FirebaseMessaging $messaging, ResolveAccount $resolve, MobileInstallation $installation): int
    {
        if (! $messaging->ready()) {
            $this->info('Mobile push is not configured.');

            return self::SUCCESS;
        }
        $deadline = microtime(true) + 50;
        $count = 0;
        $failed = 0;
        $grants = MobileGrant::query()->with('account.user')->where('push_enabled', true)->whereNotNull('push_fid')
            ->whereNull('revoked_at')->orderBy('push_checked_at')->orderBy('id')->limit(max(1, min(1000, (int) $this->option('limit'))))->get();
        foreach ($grants as $grant) {
            if (microtime(true) >= $deadline) {
                break;
            }
            $lock = Cache::lock('kmail.push.'.$grant->id, 180);
            if (! $lock->get()) {
                continue;
            }
            try {
                $grant->refresh();
                if ($grant->revoked_at || ! $grant->push_enabled || ! $grant->push_fid || ! $grant->account
                    || ! in_array('mail:read', $grant->scopes, true) || $grant->issuer !== $installation->issuer()
                    || ! hash_equals($grant->server_policy, ServerIdentity::policyFingerprint())) {
                    $grant->update(['push_enabled' => false]);

                    continue;
                }
                $request = Request::create('/');
                $request->attributes->set('mobile_grant', $grant);
                $vault = new MobileCredentialVault($request);
                $mailbox = app()->makeWith(LiveMailbox::class, ['vault' => $vault]);
                $context = $resolve->handle($grant->account->user, $grant->account_id);
                $status = $mailbox->pollStatus($context, $grant->push_uidnext, $grant->push_uidvalidity);
                $messages = $status['messages'];
                if ($grant->push_uidnext > 0 && $grant->push_uidvalidity === $status['uidvalidity'] && count($messages) > 0) {
                    $last = $messages[array_key_last($messages)];
                    if (! $messaging->send($grant->push_fid, ['installation_id' => $installation->id(),
                        'account_id' => $grant->account_id, 'message_id' => $last['id']])) {
                        MobileGrant::query()->whereKey($grant->id)->where('push_fid_hash', $grant->push_fid_hash)
                            ->update(['push_fid' => null, 'push_fid_hash' => null, 'push_enabled' => false]);

                        continue;
                    }
                }
                MobileGrant::query()->whereKey($grant->id)->whereNull('revoked_at')->where('push_fid_hash', $grant->push_fid_hash)
                    ->update(['push_uidnext' => $status['uidnext'], 'push_uidvalidity' => $status['uidvalidity'], 'push_checked_at' => now()]);
                $count++;
            } catch (CredentialUnavailable) {
                $grant->update(['push_enabled' => false]);
            } catch (Throwable) {
                MobileGrant::query()->whereKey($grant->id)->update(['push_checked_at' => now()]);
                $failed++;
            } finally {
                $lock->release();
            }
        }
        $this->info('Checked '.$count.' registrations; '.$failed.' require a later retry.');

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
