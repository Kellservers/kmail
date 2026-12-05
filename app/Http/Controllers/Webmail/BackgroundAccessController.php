<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Contracts\Credentials\CredentialVault;
use App\Http\Controllers\Controller;
use App\Models\AccountCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BackgroundAccessController extends Controller
{
    public function show(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $credential = AccountCredential::query()->where('account_id', $account)->whereNull('revoked_at')->where('expires_at', '>', now())->latest()->first();

        return response()->json(['data' => ['allowed' => config('features.background') === true && config('webmail.credentials.persistent') === true, 'enabled' => $credential !== null && config('features.background') === true && config('webmail.credentials.persistent') === true, 'expires' => $credential?->expires_at?->toIso8601String(), 'worker_running' => Cache::has('kmail.scheduler.heartbeat')]]);
    }

    public function update(Request $request, string $account, ResolveAccount $resolve, CredentialVault $vault): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['enabled' => ['required', 'boolean'], 'confirmed' => ['exclude_unless:enabled,true', 'required', 'accepted']]);
        abort_if($data['enabled'] && (config('features.background') !== true || config('webmail.credentials.persistent') !== true), 403, 'Your administrator has disabled persistent background access.');
        $credential = $data['enabled'] ? $vault->get($context) : null;
        DB::transaction(function () use ($account, $credential): void {
            AccountCredential::query()->where('account_id', $account)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            if ($credential) {
                $record = new AccountCredential(['kind' => $credential->kind, 'secret' => $credential->reveal(), 'key_version' => 'app-key', 'expires_at' => $credential->kind === 'password' ? now()->addDays(7) : $credential->expiresAt]);
                $record->account_id = $account;
                $record->save();
            }
        });

        return $this->show($request, $account, $resolve);
    }
}
