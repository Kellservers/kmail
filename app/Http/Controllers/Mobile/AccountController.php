<?php

namespace App\Http\Controllers\Mobile;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\LiveMailbox;
use App\Application\Mobile\MobileInstallation;
use App\Http\Controllers\Controller;
use App\Http\Resources\MailAccountResource;
use App\Models\Draft;
use App\Models\MutationOperation;
use App\Models\OutboundMessage;
use App\Models\SnoozedMessage;
use App\Models\UserPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request, MobileInstallation $installation): JsonResponse
    {
        $grant = $request->attributes->get('mobile_grant');

        return response()->json(['data' => ['issuer' => $installation->issuer(), 'installation_id' => $installation->id(), 'user' => ['id' => $request->user()->id, 'name' => $request->user()->name], 'account' => new MailAccountResource($grant->account), 'grant_id' => $grant->id, 'scopes' => $request->user()->token()->scopes, 'capabilities' => $grant->account->capabilities]]);
    }

    public function preferences(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user(), $account);
        $preferences = UserPreference::query()->where('user_id', $context->userId)->first()?->preferences['mailboxes'][$account] ?? [];

        return response()->json(['data' => array_replace(['timezone' => 'UTC', 'page_size' => 25, 'keyboard' => false, 'html' => false], array_intersect_key($preferences, array_flip(['timezone', 'page_size', 'keyboard', 'html'])))]);
    }

    public function activity(Request $request, string $account, string $section, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user(), $account);
        abort_unless(in_array($section, ['snoozed', 'scheduled', 'outbox'], true), 404);
        if ($section === 'snoozed') {
            $records = SnoozedMessage::query()->where('account_id', $account)->whereIn('state', ['sleeping', 'waking', 'uncertain', 'access_required'])->latest()->limit(100)->get()->map(fn ($snooze): array => ['id' => $snooze->message_reference_id, 'snooze_id' => $snooze->id, 'subject' => $snooze->recovery['subject'] ?? 'Snoozed message', 'date' => $snooze->wake_at->toIso8601String(), 'state' => $snooze->state])->all();
        } else {
            $pending = MutationOperation::query()->where('account_id', $account)->where('kind', 'scheduled_send')->whereIn('state', $section === 'scheduled' ? ['pending', 'submitting'] : ['pending', 'submitting', 'failed', 'uncertain'])->latest()->limit(100)->get();
            $drafts = Draft::query()->where('account_id', $account)->whereIn('id', $pending->map(fn ($operation) => $operation->reconciliation['draft_id']))->get()->keyBy('id');
            $records = $pending->map(fn ($operation): array => ['id' => $operation->id, 'subject' => $drafts->get($operation->reconciliation['draft_id'])?->content['subject'] ?? '(No subject)', 'date' => $operation->reconciliation['wake_at'], 'state' => $operation->state, 'queued' => true])->all();
            if ($section === 'outbox') {
                $outbound = OutboundMessage::query()->where('account_id', $account)->whereIn('state', ['queued', 'submitting', 'failed', 'retryable', 'uncertain', 'sent_copy_pending'])->latest()->limit(100)->get()->map(fn ($message): array => ['id' => $message->id, 'subject' => $message->snapshot['subject'] ?? '(No subject)', 'date' => $message->updated_at->toIso8601String(), 'state' => $message->state->value, 'outbound' => true])->all();
                $records = array_merge($records, $outbound);
            }
        }

        return response()->json(['data' => ['messages' => $records, 'notice' => 'Showing up to 100 recent records of each type.']]);
    }

    public function quota(Request $request, string $account, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        return response()->json(['data' => $mailbox->quota($resolve->handle($request->user(), $account))]);
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => [new MailAccountResource($request->attributes->get('mobile_grant')->account)]]);
    }
}
