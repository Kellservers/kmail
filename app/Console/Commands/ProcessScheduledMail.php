<?php

namespace App\Console\Commands;

use App\Application\Accounts\ResolveAccount;
use App\Application\Delivery\SendDraft;
use App\Contracts\Providers\ProfileRegistry;
use App\Infrastructure\Credentials\BackgroundCredentialVault;
use App\Infrastructure\Mail\DraftSmtpTransport;
use App\Infrastructure\Mail\ProtocolProbe;
use App\Models\Draft;
use App\Models\MutationOperation;
use App\Models\OutboundMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

#[Signature('kmail:process-scheduled')]
#[Description('Process due Kmail scheduled deliveries without resending uncertain mail')]
class ProcessScheduledMail extends Command
{
    public function handle(ResolveAccount $resolve, BackgroundCredentialVault $vault, ProfileRegistry $profiles, ProtocolProbe $probe): int
    {
        Cache::put('kmail.scheduler.heartbeat', true, 90);
        $sender = new SendDraft(new DraftSmtpTransport($vault, $profiles, $probe));
        $due = MutationOperation::query()->where('kind', 'scheduled_send')->where('state', 'pending')->where('reconciliation->wake_at', '<=', now()->utc()->toIso8601String())->orderBy('created_at')->limit(100)->get();
        foreach ($due as $candidate) {
            $claimed = DB::transaction(function () use ($candidate): ?MutationOperation {
                $operation = MutationOperation::query()->whereKey($candidate->id)->lockForUpdate()->firstOrFail();
                if ($operation->state !== 'pending' || now()->lt($operation->reconciliation['wake_at'])) {
                    return null;
                }
                $operation->update(['state' => 'submitting']);

                return $operation;
            });
            if (! $claimed) {
                continue;
            }
            try {
                abort_unless(config(($claimed->reconciliation['undo'] ?? false) ? 'features.undo_send' : 'features.scheduled_send') === true, 403);
                $account = $claimed->account;
                $context = $resolve->handle($account->user, $account->id);
                $vault->get($context);
                $draft = Draft::query()->where('account_id', $account->id)->whereKey($claimed->reconciliation['draft_id'])->firstOrFail();
                abort_unless($draft->status === 'scheduled' && $draft->revision === $claimed->reconciliation['revision'], 409);
                $draft->update(['status' => 'editing']);
                $result = $sender->handle($context, $draft->id, $claimed->reconciliation['send_key'], $claimed->reconciliation['revision']);
                $claimed->update(['state' => $result['state']]);
            } catch (Throwable) {
                $outbound = OutboundMessage::query()->where('account_id', $claimed->account_id)->where('idempotency_key', $claimed->reconciliation['send_key'])->first();
                $claimed->update(['state' => $outbound ? ($outbound->state->value === 'submitting' ? 'uncertain' : $outbound->state->value) : 'failed']);
                if (! $outbound) {
                    Draft::query()->where('account_id', $claimed->account_id)->whereKey($claimed->reconciliation['draft_id'])->where('status', 'scheduled')->update(['status' => 'editing']);
                }
            }
        }

        return self::SUCCESS;
    }
}
