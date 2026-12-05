<?php

namespace App\Application\Mail;

use App\Application\Identity\ServerIdentity;
use App\Domain\Identity\AccountContext;
use App\Models\MailAccount;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Webklex\PHPIMAP\Client;

class AllMailCursor
{
    public function page(Client $client, AccountContext $account, array $criteria, int $page, int $pageSize, ?string $cursor, Closure $metadata): array
    {
        if (! $cursor) {
            abort_unless($page === 1, 409, 'Refresh All Mail from its first page.');
            $folders = $client->getFolders(false)->filter(fn ($folder): bool => ! $folder->no_select)->sortBy('path');
            $partial = $folders->count() > 50;
            $snapshot = [];
            foreach ($folders->take(50) as $folder) {
                $validity = (int) ($folder->getStatus()['uidvalidity'] ?? 0);
                abort_unless($validity > 0, 503);
                $query = $folder->query()->all()->setFetchBody(false);
                app(MailSearch::class)->apply($query, $criteria);
                $uids = $query->search()->all();
                rsort($uids, SORT_NUMERIC);
                $snapshot[] = ['path' => $folder->path, 'delimiter' => $folder->delimiter, 'validity' => $validity, 'uids' => $uids];
            }
            $cursor = (string) Str::uuid();
            Cache::put('kmail.all-mail.'.$cursor, ['user' => $account->userId, 'account' => $account->accountId, 'policy' => ServerIdentity::policyFingerprint(), 'criteria' => $criteria, 'size' => $pageSize, 'folders' => $snapshot, 'partial' => $partial, 'folder_index' => 0, 'uid_index' => 0, 'seen' => [], 'pages' => [], 'count' => 0, 'next_page' => 1], 1200);
        }
        $lock = Cache::lock('kmail.all-mail-lock.'.$cursor, 120);
        abort_unless($lock->get(), 409, 'All Mail is already loading.');
        try {
            $state = Cache::get('kmail.all-mail.'.$cursor);
            abort_unless(is_array($state) && $state['user'] === $account->userId && $state['account'] === $account->accountId && $state['policy'] === ServerIdentity::policyFingerprint() && $state['criteria'] === $criteria && $state['size'] === $pageSize, 409, 'This All Mail view expired. Refresh it.');
            if (isset($state['pages'][$page])) {
                return $state['pages'][$page];
            }
            abort_unless($page === $state['next_page'], 409, 'Open All Mail pages consecutively.');
            $messages = [];
            $scanned = 0;
            while (count($messages) < $pageSize && $state['folder_index'] < count($state['folders']) && $scanned < 1000) {
                $current = $state['folders'][$state['folder_index']];
                $remaining = array_slice($current['uids'], $state['uid_index']);
                if (! $remaining) {
                    $state['folder_index']++;
                    $state['uid_index'] = 0;

                    continue;
                }
                $folder = $client->getFolderByPath($current['path']);
                abort_unless($folder && (int) ($folder->getStatus()['uidvalidity'] ?? 0) === $current['validity'], 409, 'A folder changed. Refresh All Mail.');
                $local = MailAccount::query()->findOrFail($account->accountId)->folders()->updateOrCreate(['path_hash' => hash('sha256', $current['path'])], ['remote_path' => $current['path'], 'delimiter' => $current['delimiter'], 'uidvalidity' => $current['validity']]);
                foreach ($remaining as $uid) {
                    $state['uid_index']++;
                    $scanned++;
                    $client->openFolder($folder->path);
                    if ($client->getConnection()->search(['UID', (string) $uid])->validatedData() === []) {
                        continue;
                    }
                    $message = $folder->query()->setFetchBody(false)->setFetchFlags(true)->getMessageByUid((int) $uid);
                    $messageId = trim((string) $message->getMessageId(), '<> ');
                    $dedup = $messageId !== '' ? hash('sha256', $messageId) : $local->id.':'.$current['validity'].':'.$uid;
                    if (isset($state['seen'][$dedup])) {
                        if ($scanned >= 1000) {
                            break;
                        }

                        continue;
                    }
                    $state['seen'][$dedup] = true;
                    $reference = $local->messages()->firstOrNew(['account_id' => $account->accountId, 'uidvalidity' => $current['validity'], 'uid' => (int) $uid]);
                    $reference->account_id = $account->accountId;
                    $reference->message_id = $messageId;
                    if (! $reference->exists) {
                        $reference->resolution_state = 'resolved';
                    }
                    $reference->save();
                    $messages[] = ['id' => $reference->id, ...$metadata($message)];
                    if (count($messages) >= $pageSize || $scanned >= 1000) {
                        break;
                    }
                }
            }
            while ($state['folder_index'] < count($state['folders']) && $state['uid_index'] >= count($state['folders'][$state['folder_index']]['uids'])) {
                $state['folder_index']++;
                $state['uid_index'] = 0;
            }
            $hasMore = $state['folder_index'] < count($state['folders']);
            $state['count'] += count($messages);
            $state['next_page']++;
            $result = ['messages' => $messages, 'page' => $page, 'page_size' => $pageSize, 'total' => $state['count'], 'total_is_exact' => ! $hasMore, 'has_more' => $hasMore, 'cursor' => $cursor, 'notice' => ($state['partial'] ? 'Partial coverage: first 50 folders. ' : 'All selectable folders. ').'Deduplicated by Message-ID; grouped by folder. Total is finalized when the snapshot is fully scanned.'];
            $state['pages'][$page] = $result;
            Cache::put('kmail.all-mail.'.$cursor, $state, 1200);

            return $result;
        } finally {
            $lock->release();
        }
    }
}
