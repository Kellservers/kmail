<?php

namespace App\Application\Mail;

use App\Contracts\Credentials\CredentialVault;
use App\Contracts\Providers\ProfileRegistry;
use App\Domain\Identity\AccountContext;
use App\Infrastructure\Mail\ProtocolProbe;
use App\Models\CachedMessage;
use App\Models\Label;
use App\Models\MailAccount;
use App\Models\MailFolder;
use App\Models\MessageReference;
use App\Models\MutationOperation;
use App\Models\SnoozedMessage;
use App\Models\UserPreference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    public function pollStatus(AccountContext $account, int $afterUid, int $validity): array
    {
        $client = $this->client($account);
        try {
            $client->connect();
            $status = $client->getConnection()->folderStatus('INBOX')->validatedData();
            $currentValidity = (int) ($status['uidvalidity'] ?? 0);
            $next = (int) ($status['uidnext'] ?? 0);
            abort_unless($currentValidity > 0 && $next > 0, 503);
            $messages = [];
            if ($afterUid > 0 && $validity === $currentValidity && $next > $afterUid) {
                $folder = $client->getFolderByPath('INBOX');
                $local = MailAccount::query()->findOrFail($account->accountId)->folders()->updateOrCreate(['path_hash' => hash('sha256', $folder->path)], ['remote_path' => $folder->path, 'delimiter' => $folder->delimiter, 'uidvalidity' => $currentValidity]);
                $client->openFolder($folder->path);
                $uids = array_values(array_filter($client->getConnection()->search(['UID', $afterUid.':*'])->validatedData(), fn ($uid): bool => (int) $uid >= $afterUid));
                sort($uids, SORT_NUMERIC);
                foreach (array_slice($uids, -20) as $uid) {
                    $message = $folder->query()->setFetchBody(false)->setFetchFlags(true)->getMessageByUid((int) $uid);
                    $reference = $local->messages()->firstOrNew(['account_id' => $account->accountId, 'uidvalidity' => $currentValidity, 'uid' => (int) $uid]);
                    $reference->account_id = $account->accountId;
                    $reference->message_id = trim((string) $message->getMessageId(), '<> ');
                    if (! $reference->exists) {
                        $reference->resolution_state = 'resolved';
                    }
                    $reference->save();
                    $messages[] = ['id' => $reference->id, ...$this->metadata($message)];
                }
            }

            return ['uidvalidity' => $currentValidity, 'uidnext' => $next, 'unread' => max(0, (int) ($status['unseen'] ?? 0)), 'messages' => $messages];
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
            $subscriptions = null;
            try {
                $connection = $client->getConnection();
                $response = $connection->requestAndResponse('LSUB', [$connection->escapeString(''), $connection->escapeString('*')])->setCanBeEmpty(true)->validatedData();
                $subscriptions = [];
                foreach ($response as $line) {
                    if (is_array($line) && ($line[0] ?? null) === 'LSUB' && isset($line[3])) {
                        $subscriptions[] = $line[3];
                    }
                }
            } catch (\Throwable) {
            }
            $result = [];
            foreach ($client->getFolders(false) as $folder) {
                if ($folder->no_select) {
                    continue;
                }
                $local = MailAccount::query()->findOrFail($account->accountId)->folders()->updateOrCreate(
                    ['path_hash' => hash('sha256', $folder->path)],
                    ['remote_path' => $folder->path, 'delimiter' => $folder->delimiter, ...($subscriptions !== null ? ['subscribed' => in_array($folder->path, $subscriptions, true)] : [])],
                );
                $result[] = ['id' => $local->id, 'name' => $folder->name, 'path' => $folder->full_name, 'depth' => $folder->delimiter !== '' ? min(8, substr_count($folder->path, $folder->delimiter)) : 0, 'role' => $local->role, 'subscribed' => $subscriptions !== null ? $local->subscribed : null];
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
                foreach (['sent', 'archive', 'spam', 'trash', 'all-mail', 'drafts'] as $role) {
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
                    $connection->subscribeFolder($newPath)->validatedData();
                } else {
                    if ($local->subscribed) {
                        $connection->unsubscribeFolder($path)->validatedData();
                    }
                    try {
                        $connection->renameFolder($path, $newPath)->validatedData();
                    } catch (Throwable $exception) {
                        if ($local->subscribed) {
                            $connection->subscribeFolder($path)->validatedData();
                        }
                        throw $exception;
                    }
                    $local->update(['remote_path' => $newPath]);
                    if ($local->subscribed) {
                        $connection->subscribeFolder($newPath)->validatedData();
                    }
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

    public function selection(AccountContext $account, string $section, string $search): array
    {
        $criteria = app(MailSearch::class)->parse($search);
        if (str_starts_with($section, 'label:')) {
            abort_unless($criteria === [], 422, 'Search labels from their own view without server search filters.');
            $label = Label::query()->where('account_id', $account->accountId)->whereKey(substr($section, 6))->firstOrFail();
            $query = MessageReference::query()->where('account_id', $account->accountId)->where('resolution_state', 'resolved')->whereHas('labels', fn ($query) => $query->where('labels.id', $label->id));

            $total = $query->count();

            return ['ids' => $query->limit(1000)->pluck('id')->all(), 'total' => $total];
        }
        $client = $this->client($account);
        try {
            $client->connect();
            if (in_array($section, ['starred', 'important'], true) || ($section === 'all-mail' && ! app(MailFolderResolver::class)->resolve($client, 'all-mail', $account->accountId))) {
                $folders = $client->getFolders(false)->filter(fn ($folder): bool => ! $folder->no_select)->sortBy('path')->take(50);
            } elseif (str_starts_with($section, 'folder:')) {
                $local = MailFolder::query()->where('account_id', $account->accountId)->whereKey(substr($section, 7))->firstOrFail();
                $folders = collect([$client->getFolderByPath($local->remote_path)])->filter();
            } else {
                $folders = collect([app(MailFolderResolver::class)->resolve($client, $section, $account->accountId)])->filter();
            }
            $ids = [];
            $total = 0;
            foreach ($folders as $folder) {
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
                rsort($uids, SORT_NUMERIC);
                $total += count($uids);
                $chosen = array_slice($uids, 0, max(0, 1000 - count($ids)));
                if (! $chosen) {
                    continue;
                }
                $local = MailAccount::query()->findOrFail($account->accountId)->folders()->updateOrCreate(['path_hash' => hash('sha256', $folder->path)], ['remote_path' => $folder->path, 'delimiter' => $folder->delimiter, 'uidvalidity' => $validity]);
                $rows = [];
                foreach ($chosen as $uid) {
                    $rows[] = ['id' => (string) Str::uuid(), 'account_id' => $account->accountId, 'folder_id' => $local->id, 'uidvalidity' => $validity, 'uid' => (int) $uid, 'resolution_state' => 'resolved', 'created_at' => now(), 'updated_at' => now()];
                }
                foreach (array_chunk($rows, 50) as $chunk) {
                    MessageReference::query()->insertOrIgnore($chunk);
                }
                $ids = array_merge($ids, MessageReference::query()->where('account_id', $account->accountId)->where('folder_id', $local->id)->where('uidvalidity', $validity)->whereIn('uid', $chosen)->where('resolution_state', 'resolved')->pluck('id')->all());
            }

            return ['ids' => $ids, 'total' => $total];
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function listing(AccountContext $account, string $section, int $page = 1, string $search = '', ?string $cursor = null): array
    {
        $criteria = app(MailSearch::class)->parse($search);
        $preferences = UserPreference::query()->where('user_id', $account->userId)->first()?->preferences['mailboxes'][$account->accountId] ?? [];
        $pageSize = in_array($preferences['page_size'] ?? 25, [25, 50, 100], true) ? ($preferences['page_size'] ?? 25) : 25;
        $client = $this->client($account);
        try {
            $client->connect();
            if ($section === 'all-mail' && ! app(MailFolderResolver::class)->resolve($client, 'all-mail', $account->accountId)) {
                $result = app(AllMailCursor::class)->page($client, $account, $criteria, $page, $pageSize, $cursor, fn (Message $message): array => $this->metadata($message));
                $result['messages'] = $this->attachmentIndicators($result['messages']);

                return $result;
            }
            if (in_array($section, ['starred', 'important'], true)) {
                $result = app(FolderSearch::class)->listing($client, $account, $section, $criteria, $page, $pageSize, fn (Message $message): array => $this->metadata($message));
                $result['messages'] = $this->attachmentIndicators($result['messages']);

                return $result;
            }
            if (str_starts_with($section, 'label:')) {
                abort_unless($criteria === [], 422, 'Search is currently supported in server folders; select a folder first.');
                $label = Label::query()->where('account_id', $account->accountId)->whereKey(substr($section, 6))->firstOrFail();
                $references = MessageReference::query()->where('account_id', $account->accountId)->where('resolution_state', 'resolved')->whereHas('labels', fn ($query) => $query->where('labels.id', $label->id))->with('folder')->get();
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

                usort($messages, fn (array $first, array $second): int => (strtotime($second['date_iso'] ?? '') ?: 0) <=> (strtotime($first['date_iso'] ?? '') ?: 0));
                $total = count($messages);

                return ['messages' => $this->attachmentIndicators(array_slice($messages, ($page - 1) * $pageSize, $pageSize)), 'total' => $total, 'page' => $page, 'page_size' => $pageSize, 'has_more' => $total > $page * $pageSize, 'notice' => 'Local Kmail label. Newest first; stale or deleted server messages are omitted.'];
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
            foreach (collect($results->items())->sortByDesc(fn (Message $message): int => (int) $message->getUid()) as $message) {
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

            return ['messages' => $this->attachmentIndicators($messages), 'total' => $results->total(), 'page' => $page, 'page_size' => $pageSize, 'has_more' => $results->hasMorePages(),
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
                'html' => $this->incomingHtml($message, $loadImages),
                'has_remote_images' => (bool) preg_match('/<img\b[^>]*src\s*=\s*["\']https?:\/\//i', $message->getHTMLBody()),
                'references' => $this->referenceIds($message),
                'message_id' => trim((string) $message->getMessageId(), '<> '),
                'authentication' => app(TrustedAuthenticationResults::class)->parse($message->getHeader()?->raw ?? '', config('security.mail.trusted_authentication_servers', [])),
                'headers' => mb_substr($message->getHeader()?->raw ?? '', 0, 50000),
                'attachments' => $message->getAttachments()->map(fn ($attachment): array => ['id' => (string) $attachment->getPartNumber(), 'name' => (string) $attachment->getName(), 'size' => (int) $attachment->getSize(), 'type' => $attachment->getMimeType() ?? 'application/octet-stream'])->values()->all(),
                'reply_to' => ($message->getReplyTo()->first() ?: null)?->mail ?: ($message->getFrom()->first() ?: null)?->mail];
        });
    }

    public function draftFromMessage(AccountContext $account, string $id, string $mode): array
    {
        return $this->withMessage($account, $id, function (Message $message) use ($account, $id, $mode): array {
            $attachments = $message->getAttachments();
            abort_if($attachments->count() > 20 || $attachments->sum(fn ($attachment) => strlen($attachment->getContent())) > config('webmail.max_attachment_bytes'), 413);
            $disk = config('webmail.storage_disk');
            $written = [];
            try {
                return DB::transaction(function () use ($account, $id, $mode, $message, $attachments, $disk, &$written): array {
                    $subject = mb_substr(str_replace(["\r", "\n"], ' ', (string) $message->getSubject()), 0, 998);
                    $text = mb_substr($message->getTextBody() ?: html_entity_decode(strip_tags($message->getHTMLBody()), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 0, 200000);
                    $html = mb_substr($message->getHTMLBody() ?: '<p>'.nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')).'</p>', 0, 200000);
                    $draft = MailAccount::query()->findOrFail($account->accountId)->drafts()->create(['revision' => 1, 'status' => 'editing', 'content' => []]);
                    $files = [];
                    foreach ($attachments as $attachment) {
                        $bytes = $attachment->getContent();
                        $key = 'drafts/'.$account->accountId.'/'.$draft->id.'/'.Str::uuid();
                        abort_unless(Storage::disk($disk)->put($key, $bytes, ['visibility' => 'private']), 503);
                        $written[] = $key;
                        $scan = app(AttachmentScanner::class)->scan($disk, $key);
                        abort_if($scan === 'infected' || (config('security.attachments.require_scan') && $scan !== 'clean'), 422, 'An original attachment did not pass the configured security scan.');
                        $name = preg_replace('/[\x00-\x1f\x7f\/\\\\]/', '_', (string) $attachment->getName()) ?: 'attachment';
                        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'application/octet-stream';
                        $file = $draft->attachments()->make(['disk' => $disk, 'storage_key' => $key, 'filename' => mb_substr($name, 0, 255), 'mime_type' => $mime, 'size' => strlen($bytes), 'checksum' => hash('sha256', $bytes), 'scan_status' => $scan, 'expires_at' => now()->addDays(7)]);
                        $file->account_id = $account->accountId;
                        $file->save();
                        $oldId = $attachment->getId();
                        $html = str_replace(['cid:'.$oldId.'"', 'cid:'.$oldId."'"], ['cid:kmail-'.$file->id.'@kmail.local"', 'cid:kmail-'.$file->id."@kmail.local'"], $html);
                        $files[] = $file->only('id', 'filename', 'mime_type', 'size', 'scan_status');
                    }
                    $content = ['mode' => $mode === 'forward' ? 'forward' : 'compose', 'to' => $mode === 'forward' ? '' : implode(', ', array_map(fn ($address) => $address->mail, $message->getTo()->toArray())), 'cc' => $mode === 'forward' ? '' : implode(', ', array_map(fn ($address) => $address->mail, $message->getCc()->toArray())), 'subject' => $mode === 'forward' ? 'Fwd: '.preg_replace('/^Fwd:\s*/i', '', $subject) : $subject, 'text' => $mode === 'forward' ? "\n\n".$text : $text, 'html' => app(SafeEmailHtml::class)->sanitize($mode === 'forward' ? '<p></p><blockquote>'.$html.'</blockquote>' : $html, false, true)];
                    if ($mode === 'remote-draft') {
                        $draft->remote_reference_id = $id;
                    }
                    $draft->content = $content;
                    $draft->save();

                    return ['id' => $draft->id, 'revision' => $draft->revision, 'content' => $content, 'attachments' => $files];
                });
            } catch (\Throwable $exception) {
                foreach ($written as $key) {
                    Storage::disk($disk)->delete($key);
                }
                throw $exception;
            }
        });
    }

    public function conversation(AccountContext $account, string $id): array
    {
        return $this->withMessage($account, $id, function (Message $current, Client $client) use ($account): array {
            preg_match_all('/<([^<>\s]+@[^<>\s]+)>/', (string) $current->getHeader()->get('references').' '.(string) $current->getHeader()->get('in_reply_to'), $ids);
            $root = $ids[1][0] ?? trim((string) $current->getMessageId(), '<> ');
            abort_unless($root !== '' && strlen($root) <= 998 && ! preg_match('/[\r\n]/', $root), 422);
            $folders = $client->getFolders(false)->filter(fn ($folder): bool => ! $folder->no_select)->sortBy('path');
            $partial = $folders->count() > 50;
            $messages = [];
            $seen = [];
            foreach ($folders->take(50) as $folder) {
                $validity = (int) ($folder->getStatus()['uidvalidity'] ?? 0);
                abort_unless($validity > 0, 503);
                $client->openFolder($folder->path);
                $needle = $client->getConnection()->escapeString('<'.$root.'>');
                $uids = $client->getConnection()->search(['OR', 'HEADER', 'Message-ID', $needle, 'HEADER', 'References', $needle])->validatedData();
                if (! $uids) {
                    continue;
                }
                $local = MailAccount::query()->findOrFail($account->accountId)->folders()->updateOrCreate(['path_hash' => hash('sha256', $folder->path)], ['remote_path' => $folder->path, 'delimiter' => $folder->delimiter, 'uidvalidity' => $validity]);
                foreach (array_slice($uids, -25) as $uid) {
                    $message = $folder->query()->setFetchBody(false)->setFetchFlags(true)->getMessageByUid((int) $uid);
                    $messageId = trim((string) $message->getMessageId(), '<> ');
                    if (isset($seen[$messageId])) {
                        continue;
                    }
                    $seen[$messageId] = true;
                    $reference = $local->messages()->firstOrNew(['account_id' => $account->accountId, 'uidvalidity' => $validity, 'uid' => (int) $uid]);
                    $reference->account_id = $account->accountId;
                    $reference->message_id = $messageId;
                    if (! $reference->exists) {
                        $reference->resolution_state = 'resolved';
                    }
                    $reference->save();
                    $messages[] = ['id' => $reference->id, ...$this->metadata($message)];
                    if (count($messages) >= 25) {
                        $partial = true;
                        break 2;
                    }
                }
            }
            usort($messages, fn (array $first, array $second): int => strcmp($first['date_iso'] ?? '', $second['date_iso'] ?? ''));

            return ['messages' => $messages, 'notice' => $partial ? 'Partial conversation: up to 25 messages across the first 50 selectable folders.' : 'Conversation matched by Message-ID and References across selectable folders.'];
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

            $messageId = trim((string) $message->getMessageId(), '<> ');
            if ($reference->message_id !== $messageId) {
                $reference->update(['message_id' => $messageId]);
            }
            $reference->cache()->updateOrCreate([], ['subject' => (string) $message->getSubject(), 'has_attachments' => $message->hasAttachments(), 'size' => (int) $message->getSize(), 'cached_at' => now()]);

            return $callback($message, $client);
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function markRead(AccountContext $account, string $id, bool $read = true): array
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
            $client->getConnection()->store(['\\Seen'], $reference->uid, mode: $read ? '+' : '-', uid: IMAP::ST_UID)->validatedData();
            $inbox = $client->getConnection()->folderStatus('INBOX')->validatedData();

            return ['id' => $reference->id, 'unread' => ! $read, 'inbox_unread' => max(0, (int) ($inbox['unseen'] ?? 0))];
        } finally {
            try {
                $client->disconnect();
            } catch (\Throwable) {
            }
        }
    }

    public function setStarred(AccountContext $account, string $id, bool $starred): array
    {
        return $this->setFlag($account, $id, '\\Flagged', 'starred', $starred);
    }

    public function setImportant(AccountContext $account, string $id, bool $important): array
    {
        return $this->setFlag($account, $id, '$Important', 'important', $important);
    }

    private function setFlag(AccountContext $account, string $id, string $flag, string $field, bool $enabled): array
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
            $client->getConnection()->store([$flag], $reference->uid, mode: $enabled ? '+' : '-', uid: IMAP::ST_UID)->validatedData();

            return ['id' => $reference->id, $field => $enabled];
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
        abort_unless(in_array($destination, ['inbox', 'archive', 'spam', 'trash'], true) || preg_match('/^folder:[a-f0-9-]{36}$/', $destination), 422);
        $client = $this->client($account);
        try {
            $client->connect();
            $connection = $client->getConnection();
            $capabilities = $this->capabilities($client);
            abort_unless(in_array('MOVE', $capabilities, true) || in_array('UIDPLUS', $capabilities, true) || in_array('IMAP4REV2', $capabilities, true), 409, 'This server does not support safe message moves.');
            if (str_starts_with($destination, 'folder:')) {
                $destinationLocal = MailFolder::query()->where('account_id', $account->accountId)->whereKey(substr($destination, 7))->firstOrFail();
                $target = $client->getFolderByPath($destinationLocal->remote_path);
            } else {
                $target = app(MailFolderResolver::class)->resolve($client, $destination, $account->accountId);
            }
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
            array_walk_recursive($mappingResponse, function ($value) use (&$lines): void {
                $lines[] = (string) $value;
            });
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

            SnoozedMessage::query()->where('account_id', $account->accountId)->where('message_reference_id', $id)->where('state', 'sleeping')->update(['state' => 'cancelled']);

            return ['id' => $id, 'destination' => $destination, 'destination_id' => isset($destinationReference) ? $destinationReference->id : null];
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

    private function incomingHtml(Message $message, bool $loadImages): string
    {
        $html = mb_substr($message->getHTMLBody(), 0, 200000);
        $total = 0;
        foreach ($message->getAttachments() as $attachment) {
            $bytes = $attachment->getContent();
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
            if (! in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true) || strlen($bytes) > 2097152 || $total + strlen($bytes) > 5242880) {
                continue;
            }
            $id = $attachment->getId();
            if (! str_contains($html, 'cid:'.$id)) {
                continue;
            }
            $total += strlen($bytes);
            $data = 'data:'.$mime.';base64,'.base64_encode($bytes);
            $html = str_replace(['cid:'.$id.'"', 'cid:'.$id."'"], [$data.'"', $data."'"], $html);
        }

        return app(SafeEmailHtml::class)->sanitize($html, $loadImages, false, true);
    }

    private function referenceIds(Message $message): array
    {
        preg_match_all('/<([^<>\s]+@[^<>\s]+)>/', (string) $message->getHeader()->get('references'), $matches);

        return array_slice(array_values(array_unique($matches[1])), -49);
    }

    private function attachmentIndicators(array $messages): array
    {
        $known = CachedMessage::query()->whereIn('message_reference_id', array_column($messages, 'id'))->pluck('has_attachments', 'message_reference_id');

        return array_map(fn (array $message): array => [...$message, 'has_attachments' => $known->get($message['id'])], $messages);
    }

    private function metadata(Message $message): array
    {
        $from = $message->getFrom()->first() ?: null;
        $date = $message->getDate()->first() ?: null;
        $flags = array_map(fn ($flag): string => strtolower(ltrim((string) $flag, '\\')), $message->getFlags()->all());

        return ['folder' => $message->getFolderPath(), 'in_inbox' => strtolower($message->getFolderPath()) === 'inbox', 'subject' => (string) $message->getSubject() ?: '(No subject)', 'sender' => $from?->personal ?: $from?->mail ?: 'Unknown sender',
            'address' => $from?->mail ?? '', 'date' => $date?->format('M j, Y · H:i') ?? '', 'date_iso' => $date?->toIso8601String(),
            'unread' => ! in_array('seen', $flags, true), 'starred' => in_array('flagged', $flags, true), 'important' => in_array('$important', $flags, true)];
    }
}
