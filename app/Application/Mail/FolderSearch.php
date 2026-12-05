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
        $snapshot = $this->snapshot($client, $account, $section, $criteria, $metadata);
        $total = count($snapshot['messages']);

        return ['messages' => array_slice($snapshot['messages'], ($page - 1) * $pageSize, $pageSize), 'total' => $total, 'page' => $page, 'page_size' => $pageSize, 'has_more' => $total > $page * $pageSize, 'notice' => $snapshot['notice']];
    }

    public function snapshot(Client $client, AccountContext $account, string $section, array $criteria, Closure $metadata): array
    {
        $folders = $client->getFolders(false)->filter(fn (Folder $folder): bool => ! $folder->no_select)->sortBy('path')->values();
        $partial = $folders->count() > 50;
        $messages = [];
        foreach ($folders->take(50) as $folder) {
            $validity = (int) ($folder->getStatus()['uidvalidity'] ?? 0);
            abort_unless($validity > 0, 503);
            $query = $folder->query()->all()->setFetchBody(false);
            if ($section === 'starred') {
                $query->where('FLAGGED');
            }
            if ($section === 'important') {
                $query->whereKeyword('$Important');
            }
            app(MailSearch::class)->apply($query, $criteria);
            $uids = $query->search()->all();
            if (! $uids) {
                continue;
            }
            $local = MailAccount::query()->findOrFail($account->accountId)->folders()->updateOrCreate(['path_hash' => hash('sha256', $folder->path)], ['remote_path' => $folder->path, 'delimiter' => $folder->delimiter, 'uidvalidity' => $validity]);
            foreach (array_chunk($uids, 100) as $chunk) {
                $headers = $folder->query()->whereUidIn($chunk)->setFetchBody(false)->setFetchFlags(true)->limit(count($chunk))->get();
                foreach ($headers as $message) {
                    $reference = $local->messages()->firstOrNew(['account_id' => $account->accountId, 'uidvalidity' => $validity, 'uid' => (int) $message->getUid()]);
                    $reference->account_id = $account->accountId;
                    $reference->message_id = trim((string) $message->getMessageId(), '<> ');
                    if (! $reference->exists) {
                        $reference->resolution_state = 'resolved';
                    }
                    $reference->save();
                    $messages[] = ['id' => $reference->id, 'message_id' => $reference->message_id, ...$metadata($message)];
                }
            }
        }
        usort($messages, static fn (array $first, array $second): int => ((strtotime($second['date_iso'] ?? '') ?: 0) <=> (strtotime($first['date_iso'] ?? '') ?: 0)) ?: strcmp($second['id'], $first['id']));

        return ['messages' => $messages, 'notice' => ($partial ? 'Partial coverage: first 50 selectable folders. ' : 'All selectable server folders. ').'Newest first across folders. Copies in separate folders are separate messages.'];
    }
}
