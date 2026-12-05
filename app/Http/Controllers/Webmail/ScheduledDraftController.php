<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Http\Controllers\Controller;
use App\Infrastructure\Credentials\BackgroundCredentialVault;
use App\Models\Draft;
use App\Models\MutationOperation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ScheduledDraftController extends Controller
{
    public function store(Request $request, string $account, string $draft, ResolveAccount $resolve, BackgroundCredentialVault $vault): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['revision' => ['required', 'integer', 'min:1'], 'idempotency_key' => ['required', 'uuid'], 'undo' => ['nullable', 'boolean'], 'send_at' => ['required', 'date', 'after:now', 'before:+1 year', 'regex:/(Z|[+-][0-9]{2}:[0-9]{2})$/']]);
        abort_unless(config(($data['undo'] ?? false) ? 'features.undo_send' : 'features.scheduled_send') === true, 403);
        $vault->get($context);
        abort_unless(Cache::has('kmail.scheduler.heartbeat'), 409, 'Background processing is offline. Contact your server administrator.');
        $operation = DB::transaction(function () use ($account, $draft, $data): MutationOperation {
            $record = Draft::query()->where('account_id', $account)->whereKey($draft)->lockForUpdate()->firstOrFail();
            $previous = MutationOperation::query()->where('account_id', $account)->where('kind', 'scheduled_send')->where('reconciliation->send_key', $data['idempotency_key'])->first();
            if ($previous) {
                abort_unless($previous->reconciliation['draft_id'] === $draft, 409);

                return $previous;
            }
            abort_unless($record->status === 'editing' && $record->revision === $data['revision'], 409);
            $addresses = array_filter(array_map('trim', preg_split('/[,;]/', $record->content['to'] ?? '')));
            Validator::make(['to' => $addresses], ['to' => ['required', 'array', 'min:1', 'max:100'], 'to.*' => ['email:rfc', 'max:254']])->validate();
            $operation = new MutationOperation(['kind' => 'scheduled_send', 'state' => 'pending', 'reconciliation' => ['draft_id' => $draft, 'revision' => $record->revision, 'send_key' => $data['idempotency_key'], 'undo' => $data['undo'] ?? false, 'wake_at' => Carbon::parse($data['send_at'])->utc()->toIso8601String()]]);
            $operation->account_id = $account;
            $operation->save();
            $record->update(['status' => 'scheduled']);

            return $operation;
        });

        return response()->json(['data' => ['id' => $operation->id, 'state' => $operation->state, 'send_at' => $operation->reconciliation['wake_at']]]);
    }

    public function update(Request $request, string $account, string $operation, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['cancel' => ['required', 'boolean'], 'send_at' => ['nullable', 'required_if:cancel,false', 'date', 'after:now', 'before:+1 year', 'regex:/(Z|[+-][0-9]{2}:[0-9]{2})$/']]);
        DB::transaction(function () use ($account, $operation, $data): void {
            $record = MutationOperation::query()->where('account_id', $account)->where('kind', 'scheduled_send')->whereKey($operation)->lockForUpdate()->firstOrFail();
            abort_unless($record->state === 'pending', 409, 'Delivery has already started. It cannot be undone.');
            if ($data['cancel']) {
                $record->update(['state' => 'cancelled']);
                Draft::query()->where('account_id', $account)->whereKey($record->reconciliation['draft_id'])->where('status', 'scheduled')->update(['status' => 'editing']);
            } else {
                $values = $record->reconciliation;
                $values['wake_at'] = Carbon::parse($data['send_at'])->utc()->toIso8601String();
                $record->update(['reconciliation' => $values]);
            }
        });

        return response()->json(['data' => ['updated' => true]]);
    }
}
