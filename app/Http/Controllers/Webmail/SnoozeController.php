<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\LiveMailbox;
use App\Application\Mail\SnoozeMailbox;
use App\Http\Controllers\Controller;
use App\Infrastructure\Credentials\BackgroundCredentialVault;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class SnoozeController extends Controller
{
    public function store(Request $request, string $account, string $message, ResolveAccount $resolve, BackgroundCredentialVault $vault, LiveMailbox $mailbox, SnoozeMailbox $snooze): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['wake_at' => ['required', 'date', 'after:now', 'before:+1 year', 'regex:/(Z|[+-][0-9]{2}:[0-9]{2})$/']]);
        abort_unless(config('features.snooze') === true, 403);
        $vault->get($context);
        abort_unless(Cache::has('kmail.scheduler.heartbeat'), 409, 'Background processing is offline. Contact your server administrator.');
        $record = $snooze->sleep($context, $message, Carbon::parse($data['wake_at'])->utc(), $mailbox);

        return response()->json(['data' => ['id' => $record->id, 'state' => $record->state]]);
    }

    public function update(Request $request, string $account, string $snoozed, ResolveAccount $resolve, LiveMailbox $mailbox, SnoozeMailbox $snooze): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $snooze->wake($context, $snoozed, $mailbox);

        return response()->json(['data' => ['awake' => true]]);
    }
}
