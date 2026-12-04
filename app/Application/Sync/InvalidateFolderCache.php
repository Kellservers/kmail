<?php

namespace App\Application\Sync;

use App\Domain\Identity\AccountContext;
use App\Domain\Identity\AccountStatus;
use App\Models\CachedMessage;
use App\Models\MailFolder;
use App\Models\MessageReference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class InvalidateFolderCache
{
    public function handle(AccountContext $account, string $folderId, int $uidValidity): void
    {
        if ($uidValidity < 1 || $uidValidity > 4294967295) {
            throw new InvalidArgumentException('Invalid UIDVALIDITY.');
        }
        DB::transaction(function () use ($account, $folderId, $uidValidity): void {
            $folder = MailFolder::query()->where('account_id', $account->accountId)
                ->whereHas('account', fn (Builder $query): Builder => $query->where('user_id', $account->userId)->where('status', AccountStatus::Connected->value))
                ->whereKey($folderId)->lockForUpdate()->firstOrFail();
            if ($folder->uidvalidity === $uidValidity) {
                return;
            }
            $references = MessageReference::query()->where('folder_id', $folder->id)->where('account_id', $account->accountId)->where('uidvalidity', '!=', $uidValidity);
            CachedMessage::query()->whereIn('message_reference_id', (clone $references)->select('id'))->delete();
            $references->update(['resolution_state' => 'stale']);
            $folder->update(['uidvalidity' => $uidValidity, 'uidnext' => null, 'highest_modseq' => null, 'message_count' => null, 'unread_count' => null]);
            $folder->syncState()->delete();
        });
    }
}
