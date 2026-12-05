<?php

namespace App\Application\Mail;

use App\Domain\Identity\AccountContext;
use App\Models\MailAccount;
use Closure;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\Folder;

class FolderSearch
{
    public function listing(Client $client, AccountContext $account, string $section, array $criteria, int $page, int $pageSize, Closure $metadata): array
    {
        $folders = $client->getFolders(false)->filter(fn (Folder $folder): bool => ! $folder->no_select)->sortBy('path')->values();
        $partial = $folders->count() > 50;
        $folders = $folders->take(50);
        $skip = ($page - 1) * $pageSize;
        $total = 0;
        $messages = [];
        foreach ($folders as $folder) {
            $status = $folder->getStatus();
            $validity = (int) ($status['uidvalidity'] ?? 0);
            abort_unless($validity > 0, 503);
            $query = $folder->query()->all()->setFetchBody(false)->setFetchFlags(true);
            if ($section === 'starred') {
                $query->where('FLAGGED');
            }
            if ($section === 'important') {
                $query->whereKeyword('$Important');
            }
            app(MailSearch::class)->apply($query, $criteria);
            $uids = $query->search()->all();
            rsort($uids, SORT_NUMERIC);
            $count = count($uids);
            $offset = max(0, $skip - $total);
            $total += $count;
            if ($total <= $skip || count($messages) >= $pageSize) {
                continue;
            }
            $local = MailAccount::query()->findOrFail($account->accountId)->folders()->updateOrCreate(['path_hash' => hash('sha256', $folder->path)], ['remote_path' => $folder->path, 'delimiter' => $folder->delimiter, 'uidvalidity' => $validity]);
            foreach (array_slice($uids, $offset, $pageSize - count($messages)) as $uid) {
                $message = $folder->query()->setFetchBody(false)->setFetchFlags(true)->getMessageByUid((int) $uid);
                $reference = $local->messages()->firstOrNew(['account_id' => $account->accountId, 'uidvalidity' => $validity, 'uid' => (int) $uid]);
                $reference->account_id = $account->accountId;
                $reference->message_id = trim((string) $message->getMessageId(), '<> ');
                if (! $reference->exists) {
                    $reference->resolution_state = 'resolved';
                }
                $reference->save();
                $messages[] = ['id' => $reference->id, ...$metadata($message)];
            }
        }

        return ['messages' => $messages, 'total' => $total, 'page' => $page, 'page_size' => $pageSize, 'has_more' => $total > $page * $pageSize, 'notice' => ($partial ? 'Partial coverage: first 50 selectable folders. ' : 'All selectable server folders. ').'Grouped by folder, newest UID first. Copies in separate folders are separate messages.'];
    }
}
