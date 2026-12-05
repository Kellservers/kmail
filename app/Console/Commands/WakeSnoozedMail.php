<?php

namespace App\Console\Commands;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\LiveMailbox;
use App\Application\Mail\SnoozeMailbox;
use App\Contracts\Providers\ProfileRegistry;
use App\Infrastructure\Credentials\BackgroundCredentialVault;
use App\Infrastructure\Mail\ProtocolProbe;
use App\Models\SnoozedMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('kmail:wake-snoozed')]
#[Description('Restore due snoozed mail to its original folder without blind retries')]
class WakeSnoozedMail extends Command
{
    public function handle(ResolveAccount $resolve, BackgroundCredentialVault $vault, ProfileRegistry $profiles, ProtocolProbe $probe, SnoozeMailbox $snooze): int
    {
        $mailbox = new LiveMailbox($vault, $profiles, $probe);
        foreach (SnoozedMessage::query()->where('state', 'sleeping')->where('wake_at', '<=', now())->with('account.user')->limit(100)->get() as $record) {
            try {
                $context = $resolve->handle($record->account->user, $record->account_id);
                $vault->get($context);
                $snooze->wake($context, $record->id, $mailbox);
            } catch (Throwable) {
                $record->refresh();
                if ($record->state === 'sleeping') {
                    $record->update(['state' => 'access_required']);
                }
            }
        }

        return self::SUCCESS;
    }
}
