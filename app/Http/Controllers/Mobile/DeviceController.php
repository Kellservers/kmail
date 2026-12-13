<?php

namespace App\Http\Controllers\Mobile;

use App\Application\Mobile\MobileTokens;
use App\Http\Controllers\Controller;
use App\Models\MobileGrant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $devices = MobileGrant::query()->where('user_id', $request->user('web')->id)->whereNull('revoked_at')->orderByDesc('authorized_at')->orderBy('id')->paginate(25, ['id', 'account_id', 'device_name', 'platform', 'authorized_at', 'last_used_at']);

        return $request->expectsJson() ? response()->json(['data' => $devices]) : view('auth.mobile-devices', ['devices' => $devices]);
    }

    public function show(Request $request): JsonResponse
    {
        $grant = $request->attributes->get('mobile_grant');

        return response()->json(['data' => $grant->only(['id', 'account_id', 'device_name', 'platform', 'authorized_at', 'last_used_at'])]);
    }

    public function destroy(Request $request, string $device, MobileTokens $tokens): JsonResponse|RedirectResponse
    {
        $grant = MobileGrant::query()->where('user_id', $request->user('web')->id)->whereKey($device)->firstOrFail();
        $tokens->revoke($grant);

        return $request->expectsJson() ? response()->json(['data' => ['revoked' => true]]) : redirect()->route('mail.mobile-devices.index')->with('success', 'Device access removed.');
    }

    public function destroyCurrent(Request $request, MobileTokens $tokens): JsonResponse
    {
        $tokens->revoke($request->attributes->get('mobile_grant'));

        return response()->json(['data' => ['revoked' => true]]);
    }
}
