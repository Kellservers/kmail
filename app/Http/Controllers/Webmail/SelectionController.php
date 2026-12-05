<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Identity\ServerIdentity;
use App\Application\Mail\LiveMailbox;
use App\Http\Controllers\Controller;
use App\Models\Label;
use App\Models\MessageReference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class SelectionController extends Controller
{
    public function store(Request $request, string $account, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['section' => ['required', 'regex:/^(inbox|sent|archive|trash|spam|starred|important|all-mail|folder:[a-f0-9-]{36}|label:[a-f0-9-]{36})$/'], 'q' => ['nullable', 'string', 'max:500']]);
        $selection = $mailbox->selection($context, $data['section'], $data['q'] ?? '');
        $token = (string) Str::uuid();
        Cache::put('kmail.selection.'.$token, ['account' => $account, 'user' => $context->userId, 'policy' => ServerIdentity::policyFingerprint(), 'ids' => $selection['ids'], 'results' => []], 1200);

        return response()->json(['data' => ['token' => $token, 'count' => count($selection['ids']), 'total' => $selection['total']]]);
    }

    public function batch(Request $request, string $account, string $token, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['offset' => ['required', 'integer', 'min:0', 'max:999'], 'action' => ['required', 'in:read,move,delete,label'], 'destination' => ['nullable', 'required_if:action,move', 'regex:/^(archive|spam|trash|inbox|folder:[a-f0-9-]{36})$/'], 'label' => ['nullable', 'required_if:action,label', 'uuid'], 'apply' => ['nullable', 'required_if:action,label', 'boolean'], 'confirmed' => ['exclude_unless:action,delete', 'required', 'accepted']]);
        $lock = Cache::lock('kmail.selection-lock.'.$token, 1800);
        abort_unless($lock->get(), 409, 'This selection is already being processed.');
        try {
            $selection = Cache::get('kmail.selection.'.$token);
            abort_unless(is_array($selection) && $selection['account'] === $account && $selection['user'] === $context->userId && hash_equals($selection['policy'], ServerIdentity::policyFingerprint()), 404, 'This selection expired. Select the results again.');
            $label = $data['action'] === 'label' ? Label::query()->where('account_id', $account)->whereKey($data['label'])->firstOrFail() : null;
            $actionKey = hash('sha256', json_encode(array_diff_key($data, ['offset' => true]), JSON_THROW_ON_ERROR));
            $outcomes = [];
            foreach (array_slice($selection['ids'], $data['offset'], 25, true) as $index => $id) {
                if (isset($selection['results'][$actionKey][$index])) {
                    $outcomes[] = $selection['results'][$actionKey][$index];

                    continue;
                }
                try {
                    match ($data['action']) {
                        'read' => $mailbox->markRead($context, $id),
                        'move' => $mailbox->move($context, $id, $data['destination']),
                        'delete' => $mailbox->permanentlyDelete($context, $id),
                        'label' => $this->label($account, $id, $label, $data['apply']),
                    };
                    $outcome = ['id' => $id, 'success' => true];
                } catch (Throwable) {
                    $outcome = ['id' => $id, 'success' => false, 'message' => 'The action could not be confirmed. Refresh and review this message before retrying.'];
                }
                $selection['results'][$actionKey][$index] = $outcome;
                Cache::put('kmail.selection.'.$token, $selection, 1200);
                $outcomes[] = $outcome;
            }

            return response()->json(['data' => ['results' => $outcomes, 'next' => $data['offset'] + count($outcomes), 'done' => count($selection['ids']) <= $data['offset'] + count($outcomes)]]);
        } finally {
            $lock->release();
        }
    }

    private function label(string $account, string $id, Label $label, bool $apply): void
    {
        $reference = MessageReference::query()->where('account_id', $account)->where('resolution_state', 'resolved')->whereKey($id)->firstOrFail();
        if ($apply) {
            $reference->labels()->syncWithoutDetaching([$label->id => ['account_id' => $account, 'sync_status' => 'local']]);
        } else {
            $reference->labels()->detach($label->id);
        }
    }
}
