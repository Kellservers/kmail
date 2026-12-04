<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\LiveMailbox;
use App\Exceptions\CredentialUnavailable;
use App\Http\Controllers\Controller;
use App\Models\MutationOperation;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class MoveRecoveryController extends Controller
{
    public function index(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $operations = MutationOperation::query()->where('account_id', $context->accountId)->where('kind', 'move')->whereIn('state', ['pending', 'uncertain'])->with('reference.folder')->latest()->limit(50)->get();

        return response()->json(['data' => $operations->map(fn (MutationOperation $operation): array => ['id' => $operation->id, 'state' => $operation->state, 'source' => $operation->reference?->folder?->remote_path ?? 'Unknown folder', 'destination' => $operation->reconciliation['destination'] ?? '', 'date' => $operation->created_at->toIso8601String()])]);
    }

    public function update(Request $request, string $account, string $operation, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['resolve' => ['required', 'boolean']]);
        try {
            return response()->json(['data' => $mailbox->inspectMove($context, $operation, $data['resolve'])]);
        } catch (CredentialUnavailable|HttpExceptionInterface|ModelNotFoundException $exception) {
            throw $exception;
        } catch (Throwable) {
            abort(503, 'Could not check this move. No retry has been unlocked.');
        }
    }
}
