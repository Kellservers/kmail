<?php

namespace App\Application\Mail;

use App\Domain\Identity\AccountContext;
use App\Models\MailAccount;
use App\Models\MessageReference;
use App\Models\SnoozedMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class SnoozeMailbox
{
    public function sleep(AccountContext $account, string $id, Carbon $wakeAt, LiveMailbox $mailbox): SnoozedMessage
    {
        $reference = MessageReference::query()->where('account_id', $account->accountId)->whereKey($id)->firstOrFail();
        $folders = $mailbox->folders($account);
        $target = collect($folders)->firstWhere('role', 'snoozed');
        if (! $target) {
            $target = collect($folders)->firstWhere('path', 'Kmail Snoozed');
            if (! $target) {
                $mailbox->manageFolder($account, 'create', null, 'Kmail Snoozed');
                $target = collect($mailbox->folders($account))->firstWhere('path', 'Kmail Snoozed');
            }
            MailAccount::query()->findOrFail($account->accountId)->folders()->whereKey($target['id'])->update(['role' => 'snoozed']);
        }
        abort_if($target['id'] === $reference->folder_id, 409, 'This message is already in the snooze folder.');
        $message = $mailbox->read($account, $id);
        $record = new SnoozedMessage(['wake_at' => $wakeAt, 'state' => 'preparing', 'recovery' => ['subject' => $message['subject']]]);
        $record->account_id = $account->accountId;
        $record->message_reference_id = $reference->id;
        $record->origin_folder_id = $reference->folder_id;
        $record->save();
        try {
            $result = $mailbox->move($account, $id, 'folder:'.$target['id']);
            abort_unless($result['destination_id'] ?? null, 409, 'The server did not provide a destination UID. Review the move in Settings.');
            $record->message_reference_id = $result['destination_id'];
            $record->state = 'sleeping';
            $record->save();
        } catch (Throwable $exception) {
            $record->update(['state' => 'uncertain']);
            throw $exception;
        }

        return $record;
    }

    public function wake(AccountContext $account, string $id, LiveMailbox $mailbox): void
    {
        $record = DB::transaction(function () use ($account, $id): SnoozedMessage {
            $record = SnoozedMessage::query()->where('account_id', $account->accountId)->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($record->state, ['sleeping', 'access_required'], true), 409, 'This snooze is already waking or needs manual review.');
            $record->update(['state' => 'waking']);

            return $record;
        });
        try {
            $mailbox->move($account, $record->message_reference_id, 'folder:'.$record->origin_folder_id);
            $record->update(['state' => 'awake']);
        } catch (Throwable $exception) {
            $record->update(['state' => 'uncertain']);
            throw $exception;
        }
    }
}
