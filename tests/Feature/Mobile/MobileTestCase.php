<?php

namespace Tests\Feature\Mobile;

use App\Application\Accounts\ResolveAccount;
use App\Application\Identity\ServerIdentity;
use App\Contracts\Credentials\CredentialVault;
use App\Domain\Identity\Credential;
use App\Infrastructure\Credentials\SessionCredentialVault;
use App\Models\MailAccount;
use Database\Seeders\MobileClientSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Tests\TestCase;

abstract class MobileTestCase extends TestCase
{
    use RefreshDatabase;

    private string $keyDirectory;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://mail.example.test', 'mobile.callback_origin' => 'https://app.example.test']);
        $this->keyDirectory = sys_get_temp_dir().'/kmail-oauth-'.Str::uuid();
        File::makeDirectory($this->keyDirectory);
        Passport::loadKeysFrom($this->keyDirectory);
        $this->artisan('passport:keys', ['--no-interaction' => true])->assertSuccessful();
        $this->seed(MobileClientSeeder::class);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->keyDirectory);
        Passport::loadKeysFrom(storage_path());
        parent::tearDown();
    }

    protected function authorizeMailbox(array $overrides = [], bool $approved = true): array
    {
        $account = MailAccount::factory()->create();
        $this->actingAs($account->user, 'web')->withSession(['webmail.server_policy' => ServerIdentity::policyFingerprint(), 'webmail.account_id' => $account->id]);
        app()->forgetInstance(CredentialVault::class);
        app(SessionCredentialVault::class)->put(app(ResolveAccount::class)->handle($account->user, $account->id), new Credential('password', 'mailbox-secret', now()->addHour()->toDateTimeImmutable()));
        $verifier = Str::random(64);
        $parameters = array_replace(['response_type' => 'code', 'client_id' => config('mobile.clients.ios.id'), 'redirect_uri' => 'https://app.example.test/oauth/ios/callback', 'scope' => 'account:read mail:read mail:write mail:send offline_access', 'state' => Str::random(64), 'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='), 'code_challenge_method' => 'S256'], $overrides);
        $response = $this->get('/oauth/authorize?'.http_build_query($parameters));
        if ($overrides !== []) {
            return [$response, $account, $verifier];
        }
        $response->assertOk()->assertSee('Connect Kmail mobile');
        $nonce = session('mobile.authorization.nonce');
        $redirect = $this->post('/oauth/authorize', ['nonce' => $nonce, 'approved' => $approved, 'device_name' => 'My phone'])->assertRedirect();
        parse_str(parse_url($redirect->headers->get('Location'), PHP_URL_QUERY), $callback);
        $this->assertSame('https://mail.example.test', $callback['iss']);
        $this->assertSame($parameters['state'], $callback['state']);

        return [$callback, $account, $verifier];
    }

    protected function exchange(array $callback, string $verifier): array
    {
        return $this->postJson('/oauth/token', ['grant_type' => 'authorization_code', 'client_id' => config('mobile.clients.ios.id'), 'redirect_uri' => 'https://app.example.test/oauth/ios/callback', 'code' => $callback['code'], 'code_verifier' => $verifier])->assertOk()->json();
    }
}
