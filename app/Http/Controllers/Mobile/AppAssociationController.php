<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppAssociationController extends Controller
{
    public function android(Request $request): JsonResponse
    {
        abort_unless($request->getSchemeAndHttpHost() === config('mobile.callback_origin'), 404);
        $fingerprint = strtoupper((string) config('mobile.android_cert_sha256'));
        abort_unless(preg_match('/^(?:[A-F0-9]{2}:){31}[A-F0-9]{2}$/D', $fingerprint), 503, 'Android app signing is not configured.');

        return response()->json([[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => 'com.kellservers.kmail',
                'sha256_cert_fingerprints' => [$fingerprint],
            ],
        ]]);
    }

    public function ios(Request $request): JsonResponse
    {
        abort_unless($request->getSchemeAndHttpHost() === config('mobile.callback_origin'), 404);
        $team = (string) config('mobile.apple_team_id');
        abort_unless(preg_match('/^[A-Z0-9]{10}$/D', $team), 503, 'Apple app signing is not configured.');

        return response()->json(['applinks' => [
            'apps' => [],
            'details' => [[
                'appID' => $team.'.com.kellservers.kmail',
                'paths' => [config('mobile.clients.ios.path')],
            ]],
        ]]);
    }
}
