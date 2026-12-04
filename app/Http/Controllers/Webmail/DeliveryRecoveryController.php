<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Delivery\SendDraft;
use App\Domain\Delivery\DeliveryState;
use App\Http\Controllers\Controller;
use App\Infrastructure\Mail\DraftSmtpTransport;
use App\Models\Draft;
use App\Models\OutboundMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DeliveryRecoveryController extends Controller
{
    public function update(Request $request, string $account, string $delivery, ResolveAccount $resolve, DraftSmtpTransport $transport, SendDraft $send): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['action' => ['required', 'in:sent-copy,retry,cancel,review-delivered,review-not-delivered'], 'confirmed' => ['required', 'accepted'], 'idempotency_key' => ['nullable', 'required_if:action,retry', 'uuid']]);
        $lock = Cache::lock('kmail.delivery-recovery.'.$account.'.'.$delivery, 120);
        abort_unless($lock->get(), 409, 'A recovery action is already in progress.');
        try {
            $record = OutboundMessage::query()->where('account_id', $account)->whereKey($delivery)->firstOrFail();
            if ($data['action'] === 'sent-copy') {
                abort_unless($record->state === DeliveryState::SentCopyPending && $record->accepted_at !== null, 409);
                $mime = $record->snapshot['mime'] ?? null;
                abort_unless(is_string($mime) && $mime !== '', 409, 'This older delivery has no recoverable MIME snapshot. Do not send it again.');
                abort_unless($transport->appendSent($context, $mime, $record->message_id), 503, 'Could not save the Sent copy. The message will not be sent again.');
                $record->update(['state' => DeliveryState::Complete]);
            } elseif ($data['action'] === 'retry') {
                $key = $data['idempotency_key'];
                if ($record->state === DeliveryState::Cancelled && $record->last_error_code === 'retry:'.$key) {
                    $retry = OutboundMessage::query()->where('account_id', $account)->where('idempotency_key', $key)->first();
                    abort_unless($retry, 409, 'Retry is already in progress.');

                    return response()->json(['data' => ['state' => $retry->state->value]]);
                }
                DB::transaction(function () use ($record, $account, $key): void {
                    $locked = OutboundMessage::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
                    abort_unless($locked->state === DeliveryState::Failed && $locked->accepted_at === null, 409, 'Only a confirmed pre-submission failure can be retried.');
                    $draft = Draft::query()->where('account_id', $account)->whereKey($record->draft_id)->lockForUpdate()->firstOrFail();
                    abort_unless($draft->status === 'editing' && $draft->revision === ($record->snapshot['draft_revision'] ?? null), 409, 'Open and review the saved draft before sending it.');
                    $locked->update(['state' => DeliveryState::Cancelled, 'last_error_code' => 'retry:'.$key]);
                });
                $result = $send->handle($context, $record->draft_id, $key, $record->snapshot['draft_revision']);

                return response()->json(['data' => $result]);
            } elseif ($data['action'] === 'cancel') {
                abort_unless(in_array($record->state, [DeliveryState::Failed, DeliveryState::Retryable, DeliveryState::Queued], true) && $record->accepted_at === null, 409);
                $record->update(['state' => DeliveryState::Cancelled]);
            } else {
                abort_unless($record->state === DeliveryState::Uncertain, 409);
                DB::transaction(function () use ($record, $data, $account): void {
                    $delivered = $data['action'] === 'review-delivered';
                    $record->update(['state' => $delivered ? DeliveryState::Complete : DeliveryState::Cancelled, 'last_error_code' => 'manually_reviewed']);
                    Draft::query()->where('account_id', $account)->whereKey($record->draft_id)->where('status', 'uncertain')->update(['status' => $delivered ? 'sent' : 'editing']);
                });
            }

            return response()->json(['data' => ['state' => $record->fresh()->state->value]]);
        } finally {
            $lock->release();
        }
    }
}
