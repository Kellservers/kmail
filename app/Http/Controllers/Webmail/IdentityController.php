<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Http\Controllers\Controller;
use App\Models\MailIdentity;
use App\Models\Signature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IdentityController extends Controller
{
    public function index(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $signatures = Signature::query()->where('account_id', $account)->whereNotNull('identity_id')->where('is_default', true)->get()->keyBy('identity_id');

        return response()->json(['data' => MailIdentity::query()->where('account_id', $account)->where('address', $context->remoteLogin)->whereNotNull('verified_at')->orderBy('display_name')->get()->map(fn (MailIdentity $identity): array => ['id' => $identity->id, 'name' => $identity->display_name, 'address' => $identity->address, 'signature_text' => $signatures->get($identity->id)?->body_text ?? '', 'signature_html' => $signatures->get($identity->id)?->body_html ?? ''])]);
    }

    public function store(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['name' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/']]);
        $identity = new MailIdentity(['display_name' => $data['name'], 'address' => $context->remoteLogin, 'reply_to' => $context->remoteLogin, 'verified_at' => now()]);
        $identity->account_id = $account;
        $identity->save();

        return response()->json(['data' => ['id' => $identity->id]]);
    }

    public function update(Request $request, string $account, string $identity, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['name' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/']]);
        MailIdentity::query()->where('account_id', $account)->whereKey($identity)->firstOrFail()->update(['display_name' => $data['name']]);

        return response()->json(['data' => ['updated' => true]]);
    }

    public function destroy(Request $request, string $account, string $identity, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $request->validate(['confirmed' => ['required', 'accepted']]);
        $record = MailIdentity::query()->where('account_id', $account)->whereKey($identity)->firstOrFail();
        $record->update(['verified_at' => null]);

        return response()->json(['data' => ['disabled' => true]]);
    }
}
