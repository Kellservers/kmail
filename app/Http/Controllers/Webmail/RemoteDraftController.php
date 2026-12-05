<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Application\Mail\RemoteDraftSync;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RemoteDraftController extends Controller
{
    public function store(Request $request, string $account, string $draft, ResolveAccount $resolve, RemoteDraftSync $sync): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['revision' => ['required', 'integer', 'min:1'], 'idempotency_key' => ['required', 'uuid'], 'new_copy' => ['nullable', 'boolean'], 'confirmed' => ['exclude_unless:new_copy,true', 'required', 'accepted']]);

        return response()->json(['data' => $sync->sync($context, $draft, $data['revision'], $data['idempotency_key'], $data['new_copy'] ?? false)]);
    }
}
