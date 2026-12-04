<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuotaController extends Controller
{
    public function __invoke(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $resolve->handle($request->user('web'), $account);
        $quota = $request->session()->get('webmail.quota.'.$account, ['supported' => false, 'reason' => 'Sign in again to retrieve mailbox storage usage.']);

        return response()->json(['data' => $quota])->header('Cache-Control', 'no-store, private');
    }
}
