<?php

namespace App\Http\Controllers\Mobile;

use App\Application\Admin\NotificationSettings;
use App\Application\Mobile\FirebaseMessaging;
use App\Application\Mobile\PushRelay;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushRegistrationController extends Controller
{
    public function show(Request $request, FirebaseMessaging $messaging): JsonResponse
    {
        $grant = $request->attributes->get('mobile_grant');

        return response()->json(['data' => ['enabled' => $messaging->ready(), 'project_id' => $this->projectId(),
            'registered' => $grant->push_enabled && $grant->push_fid !== null]]);
    }

    public function update(Request $request, FirebaseMessaging $messaging, PushRelay $relay): JsonResponse
    {
        abort_unless($messaging->ready(), 503, 'Push delivery is not configured.');
        $grant = $request->attributes->get('mobile_grant');
        abort_unless(in_array('mail:read', $grant->scopes, true), 403, 'insufficient_scope');
        $data = $request->validate(['fid' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/D'],
            'platform' => ['required', 'in:android,ios'], 'project_id' => ['required', 'string', 'max:128']]);
        abort_unless($data['project_id'] === $this->projectId() && $data['platform'] === $grant->platform, 422);
        $previousFid = $grant->push_fid;
        try {
            $relay->register($data['fid'], $grant->account_id);
        } catch (\Throwable) {
            abort(503, 'The notification relay could not register this device.');
        }
        $hash = hash('sha256', $data['fid']);
        $grant->update(['push_fid' => $data['fid'], 'push_fid_hash' => $hash, 'push_enabled' => true,
            ...(! $grant->push_enabled ? ['push_uidnext' => 0, 'push_uidvalidity' => 0] : [])]);

        if ($previousFid && $previousFid !== $data['fid']) {
            $relay->forgetDevice($previousFid, $grant->account_id);
        }

        return response()->json(['data' => ['registered' => true]]);
    }

    public function destroy(Request $request, PushRelay $relay): JsonResponse
    {
        $grant = $request->attributes->get('mobile_grant');
        $fid = $grant->push_fid;
        $grant->update(['push_fid' => null, 'push_fid_hash' => null,
            'push_enabled' => false, 'push_uidnext' => 0, 'push_uidvalidity' => 0]);

        if ($fid) {
            $relay->forgetDevice($fid, $grant->account_id);
        }

        return response()->json(['data' => ['registered' => false]]);
    }

    private function projectId(): ?string
    {
        $admin = app(NotificationSettings::class)->saved();

        return $admin['project_id'] ?? (filled(config('push-relay.client_url')) ? config('push-relay.project_id') : config('services.firebase.project_id'));
    }
}
