<?php

namespace App\Http\Controllers\Mobile;

use App\Application\Admin\NotificationSettings;
use App\Application\Mobile\FirebaseMessaging;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PushRelayController extends Controller
{
    public function health(FirebaseMessaging $messaging): JsonResponse
    {
        $sender = config('push-relay.host_enabled') === true && $messaging->directReady()
            && (app(NotificationSettings::class)->saved()['project_id'] ?? config('services.firebase.project_id')) === config('push-relay.project_id');
        $database = false;
        try {
            DB::table('push_relay_installations')->limit(1)->exists();
            DB::table('push_relay_registrations')->limit(1)->exists();
            $database = true;
        } catch (\Throwable) {
            // Health responses must not expose connection details or credentials.
        }
        $ready = $sender && $database;

        return response()->json(['ready' => $ready, 'sender_configured' => $sender, 'database_ready' => $database], $ready ? 200 : 503)
            ->header('Cache-Control', 'no-store');
    }

    private function installation(Request $request, FirebaseMessaging $messaging): string
    {
        abort_unless(config('push-relay.host_enabled') === true && $messaging->directReady(), 503);
        abort_unless((app(NotificationSettings::class)->saved()['project_id'] ?? config('services.firebase.project_id')) === config('push-relay.project_id'), 503);
        $id = (string) $request->header('X-Kmail-Installation');
        $token = $request->bearerToken();
        abort_unless(Str::isUuid($id) && is_string($token) && strlen($token) <= 256, 401);
        $installation = DB::table('push_relay_installations')->where('id', $id)->whereNull('revoked_at')->first();
        abort_unless($installation && hash_equals($installation->token_hash, hash('sha256', $token)), 401);
        abort_unless(RateLimiter::attempt('push-relay.installation.'.$id, 120, fn (): bool => true, 60), 429);

        return $id;
    }

    private function registrationId(string $installation, string $account, string $fid): string
    {
        return hash('sha256', $installation.':'.$account.':'.$fid);
    }

    public function update(Request $request, FirebaseMessaging $messaging): JsonResponse
    {
        $installation = $this->installation($request, $messaging);
        $data = $request->validate(['fid' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/D'], 'account_id' => ['required', 'uuid'], 'project_id' => ['required', 'string']]);
        abort_unless($data['project_id'] === config('push-relay.project_id'), 422);
        $id = $this->registrationId($installation, $data['account_id'], $data['fid']);
        DB::transaction(function () use ($installation, $data, $id, $request): void {
            $owner = DB::table('push_relay_installations')->where('id', $installation)->lockForUpdate()->first();
            abort_unless($owner && $owner->revoked_at === null && hash_equals($owner->token_hash, hash('sha256', $request->bearerToken())), 401);
            $existing = DB::table('push_relay_registrations')->where('id', $id)->first();
            if (! DB::table('push_relay_registrations')->where('id', $id)->where('expires_at', '>', now())->exists()) {
                abort_if(DB::table('push_relay_registrations')->where('installation_id', $installation)->where('expires_at', '>', now())->count() >= config('push-relay.registration_limit'), 429);
            }
            DB::table('push_relay_registrations')->updateOrInsert(['id' => $id], ['installation_id' => $installation, 'account_id' => $data['account_id'], 'fid' => Crypt::encryptString($data['fid']), 'expires_at' => now()->addDays(config('push-relay.registration_days')), 'created_at' => $existing?->created_at ?? now(), 'updated_at' => now()]);
        });

        return response()->json(['data' => ['registered' => true]])->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, FirebaseMessaging $messaging): JsonResponse
    {
        $installation = $this->installation($request, $messaging);
        $data = $request->validate(['fid' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/D'], 'account_id' => ['required', 'uuid']]);
        DB::table('push_relay_registrations')->where('installation_id', $installation)->where('id', $this->registrationId($installation, $data['account_id'], $data['fid']))->delete();

        return response()->json(['data' => ['registered' => false]])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, FirebaseMessaging $messaging): JsonResponse
    {
        $installation = $this->installation($request, $messaging);
        $data = $request->validate(['fid' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/D'], 'data' => ['required', 'array:installation_id,account_id,message_id'], 'data.installation_id' => ['required', 'uuid'], 'data.account_id' => ['required', 'uuid'], 'data.message_id' => ['required', 'uuid']]);
        abort_unless($data['data']['installation_id'] === $installation, 403);
        $id = $this->registrationId($installation, $data['data']['account_id'], $data['fid']);
        $registration = DB::table('push_relay_registrations')->where('installation_id', $installation)->where('id', $id)->where('expires_at', '>', now())->first();
        if (! $registration) {
            return response()->json(['data' => ['delivered' => false, 'registered' => false]])->header('Cache-Control', 'no-store');
        }
        $key = 'push-relay.delivery.'.$id.'.'.$data['data']['message_id'];
        $lock = Cache::lock($key.'.lock', 45);
        abort_unless($lock->get(), 409);
        try {
            if (Cache::get($key) === true) {
                return response()->json(['data' => ['delivered' => true]])->header('Cache-Control', 'no-store');
            }
            abort_unless(RateLimiter::attempt('push-relay.device.'.hash('sha256', $installation.':'.$data['fid']), 12, fn (): bool => true, 60), 429);
            $delivered = $messaging->sendDirect(Crypt::decryptString($registration->fid), $data['data']);
            if ($delivered) {
                Cache::put($key, true, 86400);
            } else {
                DB::table('push_relay_registrations')->where('id', $id)->delete();
            }

            return response()->json(['data' => ['delivered' => $delivered]])->header('Cache-Control', 'no-store');
        } finally {
            $lock->release();
        }
    }
}
