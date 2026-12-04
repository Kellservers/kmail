<?php

namespace App\Application\Mail;

use App\Contracts\Credentials\CredentialVault;
use App\Contracts\Providers\ProfileRegistry;
use App\Domain\Identity\AccountContext;
use App\Infrastructure\Mail\ProtocolProbe;
use App\Models\MailAccount;
use App\Models\MailFolder;
use App\Models\MessageReference;
use App\Models\MutationOperation;
use Illuminate\Support\Facades\DB;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\IMAP;
use Webklex\PHPIMAP\Message;

class LiveMailbox
{
    public function __construct(private CredentialVault $vault, private ProfileRegistry $profiles, private ProtocolProbe $probe) {}

    private function client(AccountContext $account): Client
    {
        $credential = $this->vault->get($account);
        $profile = $this->profiles->get($account->profileKey);

        return $this->probe->imap($profile->imap, $account->remoteLogin, $credential);
    }

    public function quota(AccountContext $account): array
    {
        $client = $this->client($account);
        try {
            $client->connect();
            $capabilities = $this->capabilities($client);
            if (! in_array('QUOTA', $capabilities, true)) {
                return ['supported' => false, 'reason' => 'This server does not expose mailbox storage quotas.'];
            }

            return app(MailboxQuota::class)->parse($client->getConnection()->getQuotaRoot('INBOX')->validatedData());
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function unreadCount(AccountContext $account): int
    {
        $client = $this->client($account);
        try {
            $client->connect();
            $status = $client->getConnection()->folderStatus('INBOX')->validatedData();

            return max(0, (int) ($status['unseen'] ?? 0));
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function folders(AccountContext $account): array
    {
        $client = $this->client($account);
        try {
            $client->connect();
            $result = [];
            foreach ($client->getFolders(false) as $folder) {
                if ($folder->no_select) {
                    continue;
                }
                $local = MailAccount::query()->findOrFail($account->accountId)->folders()->firstOrCreate(
                    ['path_hash' => hash('sha256', $folder->path)],
                    ['remote_path' => $folder->path, 'delimiter' => $folder->delimiter],
                );
                $result[] = ['id' => $local->id, 'name' => $folder->name, 'path' => $folder->full_name, 'depth' => $folder->delimiter !== '' ? min(8, substr_count($folder->path, $folder->delimiter)) : 0, 'role' => $local->role];
            }
            usort($result, fn (array $first, array $second): int => strnatcasecmp($first['path'], $second['path']));

            return $result;
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function manageFolder(AccountContext $account, string $action, ?string $id, ?string $name, ?string $parentId = null): array
    {
        $local = $id ? MailFolder::query()->where('account_id', $account->accountId)->whereKey($id)->firstOrFail() : null;
        $parent = $parentId ? MailFolder::query()->where('account_id', $account->accountId)->whereKey($parentId)->firstOrFail() : null;
        $client = $this->client($account);
        try {
            $client->connect();
            $connection = $client->getConnection();
            $folders = $connection->folders('', '*')->validatedData();
            $path = $local?->remote_path;
            if ($path !== null) {
                abort_unless(isset($folders[$path]), 409, 'This folder no longer exists. Refresh folders.');
            }
            $delimiter = $path ? $folders[$path]['delimiter'] : ($parent?->delimiter ?? (array_values($folders)[0]['delimiter'] ?? '/'));
            if (in_array($action, ['rename', 'delete'], true)) {
                abort_if(strtolower($path) === 'inbox' || $local->role !== null, 409, 'System or mapped folders cannot be renamed or deleted.');
                foreach (['sent', 'archive', 'spam', 'trash', 'all-mail'] as $role) {
                    abort_if(app(MailFolderResolver::class)->resolve($client, $role, $account->accountId)?->path === $path, 409, 'System folders cannot be renamed or deleted.');
                }
                foreach (array_keys($folders) as $candidate) {
                    abort_if($delimiter !== '' && str_starts_with($candidate, $path.$delimiter), 409, 'Manage child folders before renaming or deleting this folder.');
                }
            }
            if (in_array($action, ['create', 'rename'], true)) {
                abort_unless($name && ! preg_match('/[\x00-\x1f\x7f\/\\\\]/', $name) && ($delimiter === '' || ! str_contains($name, $delimiter)), 422, 'Enter a folder name without separators or control characters.');
                if ($action === 'create') {
                    abort_if($parent && (! isset($folders[$parent->remote_path]) || $parent->delimiter === '' || $parent->delimiter === null), 409, 'This parent folder does not support child folders.');
                    $newPath = $parent ? $parent->remote_path.$parent->delimiter.$name : $name;
                } else {
                    $parts = $delimiter !== '' ? explode($delimiter, $path) : [$path];
                    array_pop($parts);
                    $newPath = ($parts ? implode($delimiter, $parts).$delimiter : '').$name;
                }
                abort_if(isset($folders[$newPath]), 409, 'A folder with this name already exists.');
                if ($action === 'create') {
                    $connection->createFolder($newPath)->validatedData();
                } else {
                    $connection->renameFolder($path, $newPath)->validatedData();
                    $local->update(['remote_path' => $newPath]);
                }
            } elseif ($action === 'delete') {
                $status = $connection->folderStatus($path)->validatedData();
                abort_unless((int) ($status['messages'] ?? -1) === 0, 409, 'Only empty folders can be deleted. Move messages first.');
                $connection->deleteFolder($path)->validatedData();
            } elseif (in_array($action, ['subscribe', 'unsubscribe'], true)) {
                if ($action === 'subscribe') {
                    $connection->subscribeFolder($path)->validatedData();
                } else {
                    $connection->unsubscribeFolder($path)->validatedData();
                }
                $local->update(['subscribed' => $action === 'subscribe']);
            } else {
                abort(422);
            }

            return ['action' => $action, 'complete' => true];
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function listing(AccountContext $account, string $section, int $page = 1, string $search = ''): array
    {
        $criteria = app(MailSearch::class)->parse($search);
        $preferences = \App\Models\UserPreference::query()->where('user_id', $account->userId)->first()?->preferences['mailboxes'][$account->accountId] ?? [];
        $pageSize = in_array($preferences['page_size'] ?? 25, [25, 50, 100], true) ? ($preferences['page_size'] ?? 25) : 25;
        $client = $this->client($account);
        try {
            $client->connect();
            if (str_starts_with($section, 'label:')) {
                abort_unless($criteria === [], 422, 'Search is currently supported in server folders; select a folder first.');
                $label = \App\Models\Label::query()->where('account_id', $account->accountId)->whereKey(substr($section, 6))->firstOrFail();
                $references = MessageReference::query()->where('account_id', $account->accountId)->where('resolution_state', 'resolved')->whereHas('labels', fn ($query) => $query->where('labels.id', $label->id))->with('folder')->latest()->paginate($pageSize, ['*'], 'page', $page);
                $messages = [];
                foreach ($references as $reference) {
                    $remote = $client->getFolderByPath($reference->folder->remote_path);
                    if (! $remote || (int) ($remote->getStatus()['uidvalidity'] ?? 0) !== $reference->uidvalidity) {
                        continue;
                    }
                    $client->openFolder($reference->folder->remote_path);
                    if ($client->getConnection()->search(['UID', (string) $reference->uid])->validatedData() === []) {
                        continue;
                    }
                    $message = $remote->query()->setFetchBody(false)->setFetchFlags(true)->getMessageByUid($reference->uid);
                    $messages[] = ['id' => $reference->id, ...$this->metadata($message)];
                }

                return ['messages' => $messages, 'total' => $references->total(), 'page' => $page, 'page_size' => $pageSize, 'has_more' => $references->hasMorePages(), 'notice' => 'Local Kmail label. Stale or deleted server messages are omitted.'];
            }
            if (str_starts_with($section, 'folder:')) {
                $localFolder = MailFolder::query()->where('account_id', $account->accountId)->whereKey(substr($section, 7))->firstOrFail();
                $folder = $client->getFolderByPath($localFolder->remote_path);
            } else {
                $folder = app(MailFolderResolver::class)->resolve($client, $section, $account->accountId);
            }
            if (! $folder) {
                return ['messages' => [], 'total' => 0, 'page' => $page, 'page_size' => $pageSize, 'has_more' => false, 'notice' => 'No matching folder exists on this server.'];
            }
            $status = $folder->getStatus();
            $validity = (int) ($status['uidvalidity'] ?? 0);
            abort_unless($validity > 0, 503);
            $local = MailAccount::query()->findOrFail($account->accountId)->folders()->updateOrCreate(['path_hash' => hash('sha256', $folder->path)],
                ['remote_path' => $folder->path, 'delimiter' => $folder->delimiter, 'uidvalidity' => $validity, 'message_count' => (int) ($status['messages'] ?? 0)]);
            $query = $folder->query()->all()->setFetchBody(false)->setFetchFlags(true)->fetchOrderDesc();
            if ($section === 'starred') {
                $query->where('FLAGGED');
            } elseif ($section === 'important') {
                $query->whereKeyword('$Important');
            }
            app(MailSearch::class)->apply($query, $criteria);
            $results = $query->paginate($pageSize, $page);
            $messages = [];
            foreach ($results->items() as $message) {
                $reference = MessageReference::query()->where('account_id', $account->accountId)->where('folder_id', $local->id)->firstOrNew(['uidvalidity' => $validity, 'uid' => (int) $message->getUid()]);
                if (! $reference->exists) {
                    $reference->account_id = $account->accountId;
                    $reference->folder_id = $local->id;
                    $reference->resolution_state = 'resolved';
                    $reference->message_id = trim((string) $message->getMessageId(), '<> ');
                    $reference->save();
                }
                $messages[] = ['id' => $reference->id, ...$this->metadata($message)];
            }

            return ['messages' => $messages, 'total' => $results->total(), 'page' => $page, 'page_size' => $pageSize, 'has_more' => $results->hasMorePages(),
                'inbox_unread' => strtolower($folder->path) === 'inbox' ? max(0, (int) ($status['unseen'] ?? 0)) : null,
                'notice' => $search !== '' ? 'Search is limited to this server folder.' : (in_array($section, ['starred', 'important'], true) ? 'Filtered within Inbox.' : null)];
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function read(AccountContext $account, string $id, bool $loadImages = false): array
    {
        return $this->withMessage($account, $id, function (Message $message) use ($id, $loadImages): array {
            $text = $message->getTextBody();
            if ($text === '') {
                $text = html_entity_decode(strip_tags($message->getHTMLBody()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            return ['id' => $id, ...$this->metadata($message), 'body' => mb_substr($text, 0, 200000),
                'to' => array_values(array_map(fn ($address): string => $address->mail, $message->getTo()->toArray())),
                'cc' => array_values(array_map(fn ($address): string => $address->mail, $message->getCc()->toArray())),
                'html' => app(SafeEmailHtml::class)->sanitize($message->getHTMLBody(), $loadImages),
                'has_remote_images' => (bool) preg_match('/<img\b/i', $message->getHTMLBody()),
                'message_id' => trim((string) $message->getMessageId(), '<> '),
                'headers' => mb_substr($message->getHeader()?->raw ?? '', 0, 50000),
                'attachments' => $message->getAttachments()->map(fn ($attachment): array => ['id' => (string) $attachment->getPartNumber(), 'name' => (string) $attachment->getName(), 'size' => (int) $attachment->getSize(), 'type' => $attachment->getMimeType() ?? 'application/octet-stream'])->values()->all(),
                'reply_to' => ($message->getReplyTo()->first() ?: null)?->mail ?: ($message->getFrom()->first() ?: null)?->mail];
        });
    }

    public function attachment(AccountContext $account, string $id, string $part): array
    {
        return $this->withMessage($account, $id, function (Message $message) use ($part): array {
            if ($part === 'source') {
                return ['name' => 'message.eml', 'content' => ($message->getHeader()?->raw ?? '')."\r\n\r\n".$message->getRawBody()];
            }
            $attachment = $message->getAttachments()->first(fn ($item): bool => (string) $item->getPartNumber() === $part);
            abort_unless($attachment, 404);
            $name = preg_replace('/[\x00-\x1f\x7f\/\\\\]/', '_', (string) $attachment->getName()) ?: 'attachment';

            return ['name' => mb_substr($name, 0, 200), 'content' => $attachment->getContent()];
        });
    }

    private function withMessage(AccountContext $account, string $id, \Closure $callback): mixed
    {
        $reference = MessageReference::query()->where('account_id', $account->accountId)->whereKey($id)->firstOrFail();
        $folder = MailFolder::query()->where('account_id', $account->accountId)->whereKey($reference->folder_id)->firstOrFail();
        $client = $this->client($account);
        try {
            $client->connect();
            $remote = $client->getFolderByPath($folder->remote_path);
            abort_unless($remote, 404);
            $status = $remote->getStatus();
            abort_unless((int) ($status['uidvalidity'] ?? 0) === $reference->uidvalidity, 409);
            $message = $remote->query()->setFetchBody(false)->getMessageByUid($reference->uid);
            abort_if((int) $message->getSize() > 20971520, 413, 'This message is too large for the current reader.');
            $message->parseBody();
            return $callback($message);
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function markRead(AccountContext $account, string $id): array
    {
        $reference = MessageReference::query()->where('account_id', $account->accountId)->whereKey($id)->firstOrFail();
        $folder = MailFolder::query()->where('account_id', $account->accountId)->whereKey($reference->folder_id)->firstOrFail();
        $client = $this->client($account);
        try {
            $client->connect();
            $remote = $client->getFolderByPath($folder->remote_path);
            abort_unless($remote, 404);
            $status = $remote->getStatus();
            abort_unless((int) ($status['uidvalidity'] ?? 0) === $reference->uidvalidity, 409);
            $client->openFolder($folder->remote_path);
            $client->getConnection()->store(['\\Seen'], $reference->uid, mode: '+', uid: IMAP::ST_UID)->validatedData();
            $inbox = $client->getConnection()->folderStatus('INBOX')->validatedData();

            return ['id' => $reference->id, 'unread' => false, 'inbox_unread' => max(0, (int) ($inbox['unseen'] ?? 0))];
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function setStarred(AccountContext $account, string $id, bool $starred): array
    {
        $reference = MessageReference::query()->where('account_id', $account->accountId)->whereKey($id)->firstOrFail();
        $folder = MailFolder::query()->where('account_id', $account->accountId)->whereKey($reference->folder_id)->firstOrFail();
        $client = $this->client($account);
        try {
            $client->connect();
            $remote = $client->getFolderByPath($folder->remote_path);
            abort_unless($remote, 404);
            $status = $remote->getStatus();
            abort_unless((int) ($status['uidvalidity'] ?? 0) === $reference->uidvalidity, 409);
            $client->openFolder($folder->remote_path);
            $client->getConnection()->store(['\\Flagged'], $reference->uid, mode: $starred ? '+' : '-', uid: IMAP::ST_UID)->validatedData();

            return ['id' => $reference->id, 'starred' => $starred];
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function move(AccountContext $account, string $id, string $destination): array
    {
        $reference = MessageReference::query()->where('account_id', $account->accountId)->whereKey($id)->firstOrFail();
        $folder = MailFolder::query()->where('account_id', $account->accountId)->whereKey($reference->folder_id)->firstOrFail();
        abort_unless($reference->resolution_state === 'resolved', 409, 'Refresh this folder before moving the message.');
        abort_unless(in_array($destination, ['inbox', 'archive', 'spam', 'trash'], true), 422);
        $client = $this->client($account);
        try {
            $client->connect();
            $connection = $client->getConnection();
            $capabilities = $this->capabilities($client);
            abort_unless(in_array('MOVE', $capabilities, true) || in_array('UIDPLUS', $capabilities, true) || in_array('IMAP4REV2', $capabilities, true), 409, 'This server does not support safe message moves.');
            $target = app(MailFolderResolver::class)->resolve($client, $destination, $account->accountId);
            if ($destination === 'inbox') {
                abort_unless(app(MailFolderResolver::class)->resolve($client, 'trash', $account->accountId)?->path === $folder->remote_path, 409, 'Only messages in Trash can be restored.');
            }
            abort_unless($target, 409, 'The destination folder is not configured on this server.');
            abort_if($target->path === $folder->remote_path, 409, 'This message is already in the destination folder.');
            $remote = $client->getFolderByPath($folder->remote_path);
            abort_unless($remote, 404);
            abort_unless((int) ($remote->getStatus()['uidvalidity'] ?? 0) === $reference->uidvalidity, 409);
            $targetValidity = (int) ($target->getStatus()['uidvalidity'] ?? 0);
            abort_unless($targetValidity > 0, 503);
            $client->openFolder($folder->remote_path);
            $operation = DB::transaction(function () use ($account, $reference, $target, $targetValidity, $destination): MutationOperation {
                $locked = MessageReference::query()->whereKey($reference->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->resolution_state === 'resolved', 409, 'Another move is already in progress.');
                $locked->update(['resolution_state' => 'move_uncertain']);
                $operation = new MutationOperation(['kind' => 'move', 'state' => 'pending', 'reconciliation' => ['destination' => $destination, 'target_path' => $target->path, 'target_validity' => $targetValidity]]);
                $operation->account_id = $account->accountId;
                $operation->message_reference_id = $reference->id;
                $operation->save();

                return $operation;
            });
            if (in_array('MOVE', $capabilities, true)) {
                $mappingResponse = $connection->requestAndResponse('UID MOVE', [(string) $reference->uid, $connection->escapeString($target->path)], true)->validatedData();
            } else {
                $mappingResponse = $connection->requestAndResponse('UID COPY', [(string) $reference->uid, $connection->escapeString($target->path)], true)->validatedData();
                $connection->store(['\\Deleted'], $reference->uid, mode: '+', uid: IMAP::ST_UID)->validatedData();
                $connection->requestAndResponse('UID EXPUNGE', [(string) $reference->uid], true)->validatedData();
            }
            $lines = [];
            array_walk_recursive($mappingResponse, function ($value) use (&$lines): void { $lines[] = (string) $value; });
            if (preg_match('/\[COPYUID\s+(\d+)\s+(\d+)\s+(\d+)\]/i', implode(' ', $lines), $mapping) && (int) $mapping[2] === $reference->uid && (int) $mapping[1] === $targetValidity) {
                $destinationFolder = MailAccount::query()->findOrFail($account->accountId)->folders()->updateOrCreate(['path_hash' => hash('sha256', $target->path)], ['remote_path' => $target->path, 'delimiter' => $target->delimiter, 'uidvalidity' => $targetValidity]);
                $destinationReference = $destinationFolder->messages()->firstOrNew(['account_id' => $account->accountId, 'uidvalidity' => $targetValidity, 'uid' => (int) $mapping[3]]);
                $destinationReference->account_id = $account->accountId;
                $destinationReference->message_id = $reference->message_id;
                $destinationReference->resolution_state = 'resolved';
                $destinationReference->save();
                foreach ($reference->labels as $label) {
                    $destinationReference->labels()->syncWithoutDetaching([$label->id => ['account_id' => $account->accountId, 'sync_status' => 'local']]);
                }
            }
            $reference->update(['resolution_state' => 'moved']);
            $operation->update(['state' => 'complete']);

            return ['id' => $id, 'destination' => $destination];
        } catch (\Throwable $exception) {
            if (isset($operation)) {
                $operation->update(['state' => 'uncertain']);
            }
            throw $exception;
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function inspectMove(AccountContext $account, string $operationId, bool $resolve = false): array
    {
        $operation = MutationOperation::query()->where('account_id', $account->accountId)->where('kind', 'move')->whereKey($operationId)->firstOrFail();
        abort_unless($operation->state === 'uncertain', 409, 'This move is still running or has already been resolved.');
        $reference = MessageReference::query()->where('account_id', $account->accountId)->whereKey($operation->message_reference_id)->firstOrFail();
        $source = MailFolder::query()->where('account_id', $account->accountId)->whereKey($reference->folder_id)->firstOrFail();
        $client = $this->client($account);
        try {
            $client->connect();
            $remote = $client->getFolderByPath($source->remote_path);
            $target = $client->getFolderByPath($operation->reconciliation['target_path']);
            abort_unless($remote && $target, 409, 'A folder is missing. Manual review is required.');
            abort_unless((int) ($remote->getStatus()['uidvalidity'] ?? 0) === $reference->uidvalidity && (int) ($target->getStatus()['uidvalidity'] ?? 0) === $operation->reconciliation['target_validity'], 409, 'Folder identity changed. Manual review is required.');
            abort_unless($reference->message_id && ! preg_match('/[\r\n]/', $reference->message_id), 409, 'This message has no usable Message-ID. Manual review is required.');
            $connection = $client->getConnection();
            $client->openFolder($source->remote_path);
            $sourceExists = in_array((string) $reference->uid, array_map('strval', $connection->search(['UID', (string) $reference->uid])->validatedData()), true);
            $client->openFolder($target->path);
            $matches = $connection->search(['HEADER', 'Message-ID', $connection->escapeString('<'.$reference->message_id.'>')])->validatedData();
            $state = $sourceExists && count($matches) === 0 ? 'retry_available' : (! $sourceExists && count($matches) === 1 ? 'destination_found' : 'manual_review');
            if ($resolve) {
                abort_unless($state !== 'manual_review', 409, 'The result is ambiguous. Review both folders before making further changes.');
                DB::transaction(function () use ($operation, $reference, $state): void {
                    $locked = MutationOperation::query()->whereKey($operation->id)->lockForUpdate()->firstOrFail();
                    abort_unless($locked->state === 'uncertain', 409);
                    $reference->update(['resolution_state' => $state === 'retry_available' ? 'resolved' : 'moved']);
                    $locked->update(['state' => $state === 'retry_available' ? 'cancelled' : 'complete']);
                });
            }

            return ['id' => $operation->id, 'state' => $state, 'resolved' => $resolve];
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function permanentlyDelete(AccountContext $account, string $id): array
    {
        $reference = MessageReference::query()->where('account_id', $account->accountId)->whereKey($id)->firstOrFail();
        $folder = MailFolder::query()->where('account_id', $account->accountId)->whereKey($reference->folder_id)->firstOrFail();
        abort_unless($reference->resolution_state === 'resolved', 409, 'Refresh Trash before deleting this message.');

        $client = $this->client($account);
        try {
            $client->connect();
            $connection = $client->getConnection();
            $capabilities = $this->capabilities($client);
            abort_unless(app(MailFolderResolver::class)->resolve($client, 'trash', $account->accountId)?->path === $folder->remote_path, 409, 'Only messages in Trash can be permanently deleted.');
            abort_unless(in_array('UIDPLUS', $capabilities, true) || in_array('IMAP4REV2', $capabilities, true), 409, 'This server does not support safe permanent deletion.');
            $remote = $client->getFolderByPath($folder->remote_path);
            abort_unless($remote, 404);
            abort_unless((int) ($remote->getStatus()['uidvalidity'] ?? 0) === $reference->uidvalidity, 409, 'Trash changed. Refresh before deleting.');
            $client->openFolder($folder->remote_path);
            $connection->store(['\\Deleted'], $reference->uid, mode: '+', uid: IMAP::ST_UID)->validatedData();
            $connection->requestAndResponse('UID EXPUNGE', [(string) $reference->uid], true)->validatedData();
            $reference->update(['resolution_state' => 'deleted']);

            return ['id' => $id, 'deleted' => true];
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    /** @return array<string> */
    protected function capabilities(Client $client): array
    {
        return array_map('strtoupper', $client->getConnection()->getCapabilities()->validatedData());
    }

    private function metadata(Message $message): array
    {
        $from = $message->getFrom()->first() ?: null;
        $date = $message->getDate()->first() ?: null;
        $flags = array_map(fn ($flag): string => strtolower(ltrim((string) $flag, '\\')), $message->getFlags()->all());

        return ['subject' => (string) $message->getSubject() ?: '(No subject)', 'sender' => $from?->personal ?: $from?->mail ?: 'Unknown sender',
            'address' => $from?->mail ?? '', 'date' => $date?->format('M j, Y · H:i') ?? '', 'date_iso' => $date?->toIso8601String(),
            'unread' => ! in_array('seen', $flags, true), 'starred' => in_array('flagged', $flags, true)];
    }
}
