<?php

namespace App\Http\Controllers\Mobile;

use App\Application\Mobile\FirebaseMessaging;
use App\Application\Mobile\MobileInstallation;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DiscoveryController extends Controller
{
    public function show(MobileInstallation $installation): JsonResponse
    {
        $issuer = $installation->issuer();

        return response()->json(['product' => 'kmail', 'protocol_version' => 1, 'installation_id' => $installation->id(), 'issuer' => $issuer, 'authorization_server_metadata' => $issuer.'/.well-known/oauth-authorization-server', 'api_base_url' => $issuer.'/api/mobile/v1', 'api_versions' => [1], 'capabilities' => ['mobile_oauth' => $installation->ready(), 'push' => app(FirebaseMessaging::class)->ready()]]);
    }

    public function authorizationServer(MobileInstallation $installation): JsonResponse
    {
        abort_unless($installation->ready(), 503, 'Mobile OAuth setup is incomplete.');
        $issuer = $installation->issuer();

        return response()->json(['issuer' => $issuer, 'authorization_endpoint' => $issuer.'/oauth/authorize', 'token_endpoint' => $issuer.'/oauth/token', 'revocation_endpoint' => $issuer.'/oauth/revoke', 'response_types_supported' => ['code'], 'grant_types_supported' => ['authorization_code', 'refresh_token'], 'token_endpoint_auth_methods_supported' => ['none'], 'revocation_endpoint_auth_methods_supported' => ['none'], 'code_challenge_methods_supported' => ['S256'], 'scopes_supported' => array_keys(config('mobile.scopes')), 'authorization_response_iss_parameter_supported' => true]);
    }
}
