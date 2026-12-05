<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PreferenceController extends Controller
{
    public function update(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['timezone' => ['required', 'timezone'], 'page_size' => ['required', 'integer', 'in:25,50,100'], 'keyboard' => ['required', 'boolean'], 'html' => ['required', 'boolean']]);
        DB::transaction(function () use ($context, $data): void {
            User::query()->whereKey($context->userId)->lockForUpdate()->firstOrFail();
            $preference = UserPreference::query()->where('user_id', $context->userId)->first() ?? new UserPreference;
            $values = $preference->preferences ?? [];
            $values['mailboxes'][$context->accountId] = array_replace($values['mailboxes'][$context->accountId] ?? [], $data);
            $preference->user_id = $context->userId;
            $preference->fill(['preferences' => $values, 'version' => ($preference->version ?? 0) + 1])->save();
        });

        return response()->json(['data' => $data]);
    }
}
