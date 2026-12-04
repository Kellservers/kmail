<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Delivery\SendDraft;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SendDraftController extends Controller
{
    public function __invoke(Request $request, string $account, string $draft, ResolveAccount $resolve, SendDraft $send): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['idempotency_key' => ['required', 'uuid'], 'revision' => ['required', 'integer', 'min:1']]);
        $result = $send->handle($context, $draft, $data['idempotency_key'], $data['revision']);
        $state = $result['state'];

        return response()->json(['data' => $result, 'message' => match ($state) {
            'complete' => 'Message sent.', 'sent_copy_pending' => 'Message sent. Saving the Sent copy needs recovery.',
            'failed' => 'Could not connect to the outgoing server. Your draft is saved; you can retry.',
            default => 'Delivery could not be confirmed. Check Sent or contact your administrator before trying again.',
        }], in_array($state, ['complete', 'sent_copy_pending'], true) ? 200 : 409);
    }
}
