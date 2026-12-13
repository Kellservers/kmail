<?php

namespace App\Http\Controllers\Mobile;

use App\Application\Mobile\FirebaseMessaging;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushRegistrationController extends Controller
{
    public function show(Request $request, FirebaseMessaging $messaging): JsonResponse
    {
        $grant = $request->attributes->get('mobile_grant');

        return response()->json(['data' => ['enabled' => $messaging->ready(), 'project_id' => config('services.firebase.project_id'),
            'registered' => $grant->push_enabled && $grant->push_fid !== null]]);
    }

    public function update(Request $request, FirebaseMessaging $messaging): JsonResponse
    {
        abort_unless($messaging->ready(), 503, 'Push delivery is not configured.');
        $grant = $request->attributes->get('mobile_grant');
        abort_unless(in_array('mail:read', $grant->scopes, true), 403, 'insufficient_scope');
        $data = $request->validate(['fid' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/D'],
            'platform' => ['required', 'in:android,ios'], 'project_id' => ['required', 'string', 'max:128']]);
        abort_unless($data['project_id'] === config('services.firebase.project_id') && $data['platform'] === $grant->platform, 422);
        $hash = hash('sha256', $data['fid']);
        $grant->update(['push_fid' => $data['fid'], 'push_fid_hash' => $hash, 'push_enabled' => true,
            ...(! $grant->push_enabled ? ['push_uidnext' => 0, 'push_uidvalidity' => 0] : [])]);

        return response()->json(['data' => ['registered' => true]]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->attributes->get('mobile_grant')->update(['push_fid' => null, 'push_fid_hash' => null,
            'push_enabled' => false, 'push_uidnext' => 0, 'push_uidvalidity' => 0]);

        return response()->json(['data' => ['registered' => false]]);
    }
}
