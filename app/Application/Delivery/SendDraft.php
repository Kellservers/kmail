<?php

namespace App\Application\Delivery;

use App\Application\Mail\SafeEmailHtml;
use App\Domain\Delivery\DeliveryState;
use App\Domain\Identity\AccountContext;
use App\Infrastructure\Mail\DraftSmtpTransport;
use App\Models\Draft;
use App\Models\MailAccount;
use App\Models\MailIdentity;
use App\Models\MessageReference;
use App\Models\OutboundMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Throwable;

class SendDraft
{
    public function __construct(private DraftSmtpTransport $transport) {}

    public function handle(AccountContext $account, string $draftId, string $key, ?int $revision = null): array
    {
        [$draft, $outbound, $email] = DB::transaction(function () use ($account, $draftId, $key, $revision): array {
            $draft = Draft::query()->where('account_id', $account->accountId)->whereKey($draftId)->lockForUpdate()->firstOrFail();
            $previous = OutboundMessage::query()->where('account_id', $account->accountId)->where('idempotency_key', $key)->first();
            if ($previous) {
                abort_unless($previous->draft_id === $draft->id, 409);

                return [$draft, $previous, null];
            }
            abort_unless($draft->status === 'editing' && ($revision === null || $draft->revision === $revision), 409);
            $content = $draft->content;
            $addresses = [];
            foreach (['to', 'cc', 'bcc'] as $field) {
                $addresses[$field] = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;]/', $content[$field] ?? '')))));
            }
            Validator::make($addresses, ['to' => ['required', 'array', 'min:1', 'max:100'], 'to.*' => ['required', 'email', 'max:254'],
                'cc' => ['array', 'max:100'], 'cc.*' => ['email', 'max:254'], 'bcc' => ['array', 'max:100'], 'bcc.*' => ['email', 'max:254']])->validate();
            $identity = ! empty($content['identity_id']) ? MailIdentity::query()->where('account_id', $account->accountId)->where('address', $account->remoteLogin)->whereNotNull('verified_at')->whereKey($content['identity_id'])->firstOrFail() : null;
            $messageId = Str::uuid().'@'.substr(strrchr($account->remoteLogin, '@'), 1);
            $email = (new Email)->from(new Address($account->remoteLogin, $identity?->display_name ?? MailAccount::query()->findOrFail($account->accountId)->display_name ?? ''))->to(...$addresses['to'])->subject($content['subject'] ?? '')
                ->text($content['text'] ?? '');
            if (! ($content['plain_text'] ?? false)) {
                $email->html(app(SafeEmailHtml::class)->sanitize($content['html'] ?? nl2br(htmlspecialchars($content['text'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')), false, true));
            }
            if ($addresses['cc']) {
                $email->cc(...$addresses['cc']);
            }
            if ($addresses['bcc']) {
                $email->bcc(...$addresses['bcc']);
            }
            $email->getHeaders()->addIdHeader('Message-ID', $messageId);
            if (in_array($content['mode'] ?? null, ['reply', 'reply-all'], true) && ! empty($content['reply_reference'])) {
                $original = MessageReference::query()->where('account_id', $account->accountId)->whereKey($content['reply_reference'])->firstOrFail();
                if (is_string($original->message_id) && preg_match('/^[^<>\s]+@[^<>\s]+$/', $original->message_id)) {
                    $email->getHeaders()->addIdHeader('In-Reply-To', $original->message_id);
                    $knownReferences = MessageReference::query()->where('account_id', $account->accountId)->whereIn('message_id', array_slice($content['references'] ?? [], -49))->pluck('message_id')->all();
                    $email->getHeaders()->addIdHeader('References', array_values(array_unique([...$knownReferences, $original->message_id])));
                }
            }
            $attachments = $draft->attachments()->get();
            if ($attachments->sum('size') > config('webmail.max_attachment_bytes')) {
                throw ValidationException::withMessages(['attachments' => 'Attachments exceed the server size limit.']);
            }
            preg_match_all('/src=["\']cid:kmail-([a-f0-9-]{36})@kmail\.local["\']/i', $content['html'] ?? '', $inlineMatches);
            $inlineIds = array_values(array_unique($inlineMatches[1]));
            abort_unless(count(array_intersect($inlineIds, $attachments->pluck('id')->all())) === count($inlineIds), 422, 'An inline image is no longer available.');
            foreach ($attachments as $attachment) {
                if ($attachment->scan_status === 'infected' || (config('security.attachments.require_scan') && $attachment->scan_status !== 'clean')) {
                    throw ValidationException::withMessages(['attachments' => 'An attachment has not passed the configured security scan.']);
                }
                if (! Storage::disk($attachment->disk)->exists($attachment->storage_key)) {
                    throw ValidationException::withMessages(['attachments' => 'An uploaded attachment is no longer available.']);
                }
                $stream = Storage::disk($attachment->disk)->readStream($attachment->storage_key);
                if (in_array($attachment->id, $inlineIds, true) && ! ($content['plain_text'] ?? false)) {
                    abort_unless(in_array($attachment->mime_type, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true), 422);
                    $email->addPart((new DataPart($stream, $attachment->filename, $attachment->mime_type))->asInline()->setContentId('kmail-'.$attachment->id.'@kmail.local'));
                } else {
                    $email->attach($stream, $attachment->filename, $attachment->mime_type);
                }
            }
            $outbound = new OutboundMessage(['message_id' => $messageId, 'idempotency_key' => $key, 'snapshot' => [...$content, 'mime' => $email->toString(), 'draft_revision' => $draft->revision],
                'state' => DeliveryState::Submitting, 'attempt_count' => 1]);
            $outbound->account_id = $account->accountId;
            $outbound->draft_id = $draft->id;
            $outbound->save();
            $draft->update(['status' => 'submitting']);

            return [$draft, $outbound, $email];
        });
        if ($email === null) {
            return ['state' => $outbound->state->value];
        }
        try {
            $result = $this->transport->deliver($account, $email);
        } catch (Throwable) {
            $result = ['state' => 'uncertain'];
        }
        $state = $result['state'];
        DB::transaction(function () use ($draft, $outbound, $state): void {
            $outbound->update(['state' => $state, 'accepted_at' => in_array($state, ['complete', 'sent_copy_pending'], true) ? now() : null]);
            $draft->update(['status' => match ($state) {
                'complete', 'sent_copy_pending' => 'sent', 'failed' => 'editing', default => 'uncertain'
            }]);
        });

        return $result;
    }
}
