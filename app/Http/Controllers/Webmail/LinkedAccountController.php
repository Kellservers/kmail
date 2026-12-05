<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Contracts\Credentials\CredentialVault;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\MailAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LinkedAccountController extends Controller
{
    public function index(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $linked = $request->session()->get('webmail.linked', []);
        $linked[$account] = $request->user('web')->id;
        $request->session()->put('webmail.linked', $linked);
        $accounts = MailAccount::query()->whereIn('id', array_keys($linked))->get()->filter(fn (MailAccount $item): bool => ($linked[$item->id] ?? null) === $item->user_id);

        return response()->json(['data' => $accounts->map(fn (MailAccount $item): array => ['id' => $item->id, 'address' => $item->display_address, 'active' => $item->id === $account])->values()]);
    }

    public function store(LoginRequest $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        abort_unless(config('features.multi_account') === true, 403);
        $owner = $request->user('web');
        $resolve->handle($owner, $account);
        $quota = $request->session()->get('webmail.quota', []);
        try {
            $request->authenticate();
            $newId = $request->session()->get('webmail.account_id');
            $newUser = Auth::guard('web')->user();
            $linked = $request->session()->get('webmail.linked', []);
            $linked[$account] = $owner->id;
            $linked[$newId] = $newUser->id;
            $request->session()->put('webmail.linked', $linked);
            $quota = array_replace($quota, $request->session()->get('webmail.quota', []));
        } finally {
            Auth::guard('web')->login($owner);
            $request->session()->put('webmail.account_id', $account);
            $request->session()->put('webmail.quota', $quota);
            $request->session()->regenerate();
        }

        return response()->json(['data' => ['linked' => true]]);
    }

    public function switch(Request $request, string $account, string $target, ResolveAccount $resolve, CredentialVault $vault): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        abort_unless(config('features.multi_account') === true, 403);
        $linked = $request->session()->get('webmail.linked', []);
        abort_unless(isset($linked[$target]), 404);
        $mailbox = MailAccount::query()->whereKey($target)->where('user_id', $linked[$target])->firstOrFail();
        $context = $resolve->handle($mailbox->user, $target);
        $vault->get($context);
        Auth::guard('web')->login($mailbox->user);
        $request->session()->put('webmail.account_id', $target);
        $request->session()->regenerate();

        return response()->json(['data' => ['redirect' => route('mail.inbox')]]);
    }

    public function destroy(Request $request, string $account, string $target, ResolveAccount $resolve, CredentialVault $vault): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        abort_if($target === $account, 409, 'Switch to another mailbox or log out to disconnect the active mailbox.');
        $linked = $request->session()->get('webmail.linked', []);
        abort_unless(isset($linked[$target]), 404);
        $mailbox = MailAccount::query()->whereKey($target)->where('user_id', $linked[$target])->firstOrFail();
        $vault->revoke($resolve->handle($mailbox->user, $target));
        unset($linked[$target]);
        $request->session()->put('webmail.linked', $linked);
        $request->session()->forget('webmail.quota.'.$target);

        return response()->json(['data' => ['disconnected' => true]]);
    }
}
