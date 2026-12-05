<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\FeatureAvailability;
use App\Http\Controllers\Controller;
use App\Models\AccountCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountCapabilityController extends Controller
{
    public function __invoke(Request $request, string $account, ResolveAccount $resolve, FeatureAvailability $features): JsonResponse
    {
        $context = $resolve->handle($request->user(), $account);
        $durable = AccountCredential::query()->where('account_id', $account)->whereNull('revoked_at')->where('expires_at', '>', now())->exists();
        $availability = [];
        foreach (['scheduled_send', 'undo_send', 'snooze', 'filters', 'vacation', 'multi_account', 'oauth'] as $feature) {
            $availability[$feature] = $features->available($feature, $context, $durable);
        }

        return response()->json(['data' => [
            'account_id' => $context->accountId,
            'capabilities' => $context->capabilities->values(),
            'features' => $availability,
        ]]);
    }
}
