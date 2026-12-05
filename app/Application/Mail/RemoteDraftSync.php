<?php

namespace App\Application\Mail;

use App\Contracts\Credentials\CredentialVault;
use App\Contracts\Providers\ProfileRegistry;
use App\Domain\Identity\AccountContext;
use App\Infrastructure\Mail\ProtocolProbe;
use App\Models\Draft;
use App\Models\MailAccount;
use App\Models\MailFolder;
use App\Models\MessageReference;
use App\Models\MutationOperation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Throwable;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\IMAP;

class RemoteDraftSync
{
    public function __construct(private CredentialVault $vault, private ProfileRegistry $profiles, private ProtocolProbe $probe) {}

    public function sync(AccountContext $account, string $id, int $revision, string $key, bool $newCopy = false): array
    {
        $lock = Cache::lock('kmail.remote-draft.'.$account->accountId.'.'.$id, 180);
        abort_unless($lock->get(), 409, 'This draft is already syncing.');
        $client = null;
        $operation = null;
        try {
            $draft = Draft::query()->where('account_id', $account->accountId)->whereKey($id)->firstOrFail();
            abort_unless($draft->status === 'editing' && $draft->revision === $revision, 409, 'The local draft changed. Save before syncing.');
            $operation = MutationOperation::query()->where('account_id', $account->accountId)->where('kind', 'draft_sync')->where('reconciliation->key', $key)->first();
            if ($operation) {
                abort_unless($operation->reconciliation['draft_id'] === $id && $operation->reconciliation['revision'] === $revision, 409);
                if ($operation->state === 'complete') {
                    return ['state' => 'complete', 'revision' => $revision];
                }
            }
            $profile = $this->profiles->get($account->profileKey);
            $client = $this->probe->imap($profile->imap, $account->remoteLogin, $this->vault->get($account));
            $client->connect();
            $connection = $client->getConnection();
            $capabilities = array_map('strtoupper', $connection->getCapabilities()->validatedData());
            abort_unless(in_array('UIDPLUS', $capabilities, true) || in_array('IMAP4REV2', $capabilities, true), 409, 'Safe draft sync requires UIDPLUS. Your local draft is preserved.');
            $folder = app(MailFolderResolver::class)->resolve($client, 'drafts', $account->accountId);
            abort_unless($folder, 409, 'Choose an existing server Drafts folder in Settings.');
            $validity = (int) ($folder->getStatus()['uidvalidity'] ?? 0);
            abort_unless($validity > 0, 503);
            $old = ! $newCopy && $draft->remote_reference_id ? MessageReference::query()->where('account_id', $account->accountId)->whereKey($draft->remote_reference_id)->firstOrFail() : null;
            if ($old && ! $operation) {
                $this->assertSource($client, $account, $old);
            }
            if ($operation) {
                $client->openFolder($folder->path);
                $matches = $connection->search(['HEADER', 'X-Kmail-Draft-ID', $connection->escapeString($key)])->validatedData();
                abort_unless(count($matches) === 1 && $operation->reconciliation['target_validity'] === $validity, 409, 'This server sync is uncertain. Review the server Drafts folder before saving a new copy.');
                $uid = (int) $matches[0];
            } else {
                $email = $this->mime($account, $draft, $key);
                $operation = new MutationOperation(['kind' => 'draft_sync', 'state' => 'pending', 'reconciliation' => ['key' => $key, 'draft_id' => $id, 'revision' => $revision, 'target_path' => $folder->path, 'target_validity' => $validity, 'old_reference' => $old?->id]]);
                $operation->account_id = $account->accountId;
                $operation->save();
                $response = $connection->appendMessage($folder->path, $email, ['\\Draft'])->validatedData();
                $lines = [];
                array_walk_recursive($response, function ($value) use (&$lines): void {
                    $lines[] = (string) $value;
                });
                abort_unless(preg_match('/\[APPENDUID\s+(\d+)\s+(\d+)\]/i', implode(' ', $lines), $mapping) && (int) $mapping[1] === $validity, 409, 'The server did not confirm the new draft UID. Review Drafts before retrying.');
                $uid = (int) $mapping[2];
            }
            $local = MailAccount::query()->findOrFail($account->accountId)->folders()->updateOrCreate(['path_hash' => hash('sha256', $folder->path)], ['remote_path' => $folder->path, 'delimiter' => $folder->delimiter, 'uidvalidity' => $validity]);
            $reference = $local->messages()->firstOrNew(['account_id' => $account->accountId, 'uidvalidity' => $validity, 'uid' => $uid]);
            $reference->account_id = $account->accountId;
            $reference->resolution_state = 'resolved';
            $reference->save();
            Draft::query()->where('account_id', $account->accountId)->whereKey($id)->update(['remote_reference_id' => $reference->id]);
            $oldId = $operation->reconciliation['old_reference'] ?? null;
            if ($oldId && $oldId !== $reference->id) {
                $old = MessageReference::query()->where('account_id', $account->accountId)->whereKey($oldId)->firstOrFail();
                try {
                    $this->assertSource($client, $account, $old, true);
                    $connection->store(['\\Deleted'], $old->uid, mode: '+', uid: IMAP::ST_UID)->validatedData();
                    $connection->requestAndResponse('UID EXPUNGE', [(string) $old->uid], true)->validatedData();
                    $old->update(['resolution_state' => 'superseded']);
                } catch (Throwable) {
                    $operation->update(['state' => 'cleanup_pending']);

                    return ['state' => 'cleanup_pending', 'revision' => $revision];
                }
            }
            $operation->update(['state' => 'complete']);

            return ['state' => 'complete', 'revision' => $revision];
        } catch (Throwable $exception) {
            if ($operation && in_array($operation->state, ['pending', 'uncertain'], true)) {
                $operation->update(['state' => 'uncertain']);
            }
            throw $exception;
        } finally {
            try {
                $client?->disconnect();
            } catch (Throwable) {
            }
            $lock->release();
        }
    }

    private function assertSource(Client $client, AccountContext $account, MessageReference $reference, bool $allowMissing = false): void
    {
        $local = MailFolder::query()->where('account_id', $account->accountId)->whereKey($reference->folder_id)->firstOrFail();
        $client->openFolder($local->remote_path);
        abort_unless((int) ($client->getConnection()->folderStatus($local->remote_path)->validatedData()['uidvalidity'] ?? 0) === $reference->uidvalidity, 409, 'The server folder changed. Keep your local draft and review the server copy.');
        $uids = $client->getConnection()->search(['UID', (string) $reference->uid])->validatedData();
        abort_unless($allowMissing || in_array((string) $reference->uid, array_map('strval', $uids), true), 409, 'The server draft was changed or removed by another client. Keep the local draft and review both versions.');
    }

    private function mime(AccountContext $account, Draft $draft, string $key): string
    {
        $content = $draft->content;
        $email = (new Email)->from($account->remoteLogin)->subject($content['subject'] ?? '')->text($content['text'] ?? '');
        if (! ($content['plain_text'] ?? false)) {
            $email->html(app(SafeEmailHtml::class)->sanitize($content['html'] ?? '', false, true));
        }
        foreach (['to', 'cc', 'bcc'] as $field) {
            $addresses = array_values(array_filter(array_map('trim', preg_split('/[,;]/', $content[$field] ?? ''))));
            Validator::make(['addresses' => $addresses], ['addresses' => ['array', 'max:100'], 'addresses.*' => ['email:rfc', 'max:254']])->validate();
            if ($addresses) {
                $email->{$field}(...$addresses);
            }
        }
        $email->getHeaders()->addTextHeader('X-Unsent', '1');
        $email->getHeaders()->addTextHeader('X-Kmail-Draft-ID', $key);
        preg_match_all('/src=["\']cid:kmail-([a-f0-9-]{36})@kmail\.local["\']/i', $content['html'] ?? '', $inlineMatches);
        abort_unless(count(array_intersect($inlineMatches[1], $draft->attachments->pluck('id')->all())) === count($inlineMatches[1]), 422);
        foreach ($draft->attachments as $attachment) {
            abort_if($attachment->scan_status === 'infected' || (config('security.attachments.require_scan') && $attachment->scan_status !== 'clean'), 422);
            abort_unless(Storage::disk($attachment->disk)->exists($attachment->storage_key), 409);
            if (in_array($attachment->id, $inlineMatches[1], true) && ! ($content['plain_text'] ?? false)) {
                abort_unless(in_array($attachment->mime_type, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true), 422);
                $email->addPart((new DataPart(Storage::disk($attachment->disk)->readStream($attachment->storage_key), $attachment->filename, $attachment->mime_type))->asInline()->setContentId('kmail-'.$attachment->id.'@kmail.local'));
            } else {
                $email->attach(Storage::disk($attachment->disk)->readStream($attachment->storage_key), $attachment->filename, $attachment->mime_type);
            }
        }

        $headers = $email->getPreparedHeaders();
        if ($email->getBcc()) {
            $headers->addMailboxListHeader('Bcc', $email->getBcc());
        }

        return $headers->toString().$email->getBody()->toString();
    }
}
