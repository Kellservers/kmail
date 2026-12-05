<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\LiveMailbox;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function poll(Request $request, string $account, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $previous = UserPreference::query()->where('user_id', $context->userId)->first()?->preferences['mailboxes'][$account]['notifications'] ?? [];
        $status = $mailbox->pollStatus($context, (int) ($previous['uidnext'] ?? 0), (int) ($previous['uidvalidity'] ?? 0));
        $state = DB::transaction(function () use ($context, $account, $status): array {
            User::query()->whereKey($context->userId)->lockForUpdate()->firstOrFail();
            $record = UserPreference::query()->where('user_id', $context->userId)->first() ?? new UserPreference;
            $values = $record->preferences ?? [];
            $state = $values['mailboxes'][$account]['notifications'] ?? [];
            $items = ($state['uidvalidity'] ?? null) === $status['uidvalidity'] ? ($state['items'] ?? []) : [];
            $indexed = array_column($items, null, 'id');
            foreach ($status['messages'] as $message) {
                if (! isset($indexed[$message['id']])) {
                    $indexed[$message['id']] = [...$message, 'acknowledged' => false];
                }
            }
            $items = array_slice(array_values($indexed), -50);
            $state = ['uidvalidity' => $status['uidvalidity'], 'uidnext' => max($status['uidnext'], ($state['uidvalidity'] ?? null) === $status['uidvalidity'] ? ($state['uidnext'] ?? 0) : 0), 'items' => $items];
            $values['mailboxes'][$account]['notifications'] = $state;
            $record->user_id = $context->userId;
            $record->fill(['preferences' => $values, 'version' => ($record->version ?? 0) + 1])->save();

            return $state;
        });

        return response()->json(['data' => ['unread' => $status['unread'], 'notifications' => array_reverse($state['items']), 'has_new' => count($status['messages']) > 0]]);
    }

    public function acknowledge(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['ids' => ['required', 'array', 'max:50'], 'ids.*' => ['uuid', 'distinct']]);
        DB::transaction(function () use ($context, $account, $data): void {
            User::query()->whereKey($context->userId)->lockForUpdate()->firstOrFail();
            $record = UserPreference::query()->where('user_id', $context->userId)->firstOrFail();
            $values = $record->preferences;
            $items = $values['mailboxes'][$account]['notifications']['items'] ?? [];
            abort_unless(count(array_intersect($data['ids'], array_column($items, 'id'))) === count($data['ids']), 422);
            foreach ($items as &$item) {
                if (in_array($item['id'], $data['ids'], true)) {
                    $item['acknowledged'] = true;
                }
            }
            unset($item);
            $values['mailboxes'][$account]['notifications']['items'] = $items;
            $record->update(['preferences' => $values, 'version' => $record->version + 1]);
        });

        return response()->json(['data' => ['acknowledged' => true]]);
    }
}
