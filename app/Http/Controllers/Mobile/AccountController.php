<?php

namespace App\Http\Controllers\Mobile;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\LiveMailbox;
use App\Application\Mobile\MobileInstallation;
use App\Http\Controllers\Controller;
use App\Http\Resources\MailAccountResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request, MobileInstallation $installation): JsonResponse
    {
        $grant = $request->attributes->get('mobile_grant');

        return response()->json(['data' => ['issuer' => $installation->issuer(), 'installation_id' => $installation->id(), 'user' => ['id' => $request->user()->id, 'name' => $request->user()->name], 'account' => new MailAccountResource($grant->account), 'grant_id' => $grant->id, 'scopes' => $request->user()->token()->scopes, 'capabilities' => $grant->account->capabilities]]);
    }

    public function quota(Request $request, string $account, ResolveAccount $resolve, LiveMailbox $mailbox): JsonResponse
    {
        return response()->json(['data' => $mailbox->quota($resolve->handle($request->user(), $account))]);
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => [new MailAccountResource($request->attributes->get('mobile_grant')->account)]]);
    }
}
