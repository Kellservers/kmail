<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileCallbackTest extends TestCase
{
    public function test_callback_uses_the_kmail_layout_without_displaying_authorization_parameters(): void
    {
        config(['mobile.callback_origin' => 'https://app.example.test']);

        $this->get('https://app.example.test/oauth/ios/callback?code=private-code&state=private-state')
            ->assertOk()
            ->assertSee('Return to Kmail')
            ->assertSee('Open Kmail for iOS')
            ->assertSee('font-headline')
            ->assertDontSee('private-code')
            ->assertDontSee('private-state')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_callback_rejects_an_untrusted_origin_and_unknown_platform(): void
    {
        config(['mobile.callback_origin' => 'https://app.example.test']);

        $this->get('https://installation.example.test/oauth/ios/callback')->assertNotFound();
        $this->get('https://app.example.test/oauth/unknown/callback')->assertNotFound();
    }

    public function test_android_return_button_preserves_oauth_parameters_and_targets_the_installed_app(): void
    {
        config(['mobile.callback_origin' => 'https://app.example.test']);

        $this->get('https://app.example.test/oauth/android/callback?code=a%2Bb%26c&state=private-state&iss=https%3A%2F%2Fmail.example.test&redirect=https://evil.test')
            ->assertOk()
            ->assertSee('Open Kmail app')
            ->assertSee('intent://app.example.test/oauth/android/callback?code=a%2Bb%26c&state=private-state&iss=https%3A%2F%2Fmail.example.test#Intent;scheme=https;package=com.kellservers.kmail;end')
            ->assertDontSee('evil.test');
    }

    public function test_ios_return_button_preserves_denial_and_uses_the_registered_https_callback(): void
    {
        config(['mobile.callback_origin' => 'https://app.example.test']);

        $this->get('https://app.example.test/oauth/ios/callback?error=access_denied&state=private-state&iss=https%3A%2F%2Fmail.example.test')
            ->assertOk()
            ->assertSee('Open Kmail app')
            ->assertSee('https://app.example.test/oauth/ios/callback?state=private-state&iss=https%3A%2F%2Fmail.example.test&error=access_denied');
    }

    public function test_malformed_callback_does_not_offer_a_handoff(): void
    {
        config(['mobile.callback_origin' => 'https://app.example.test']);

        $this->get('https://app.example.test/oauth/android/callback?code[]=secret&state=state&iss=https://mail.example.test')
            ->assertOk()->assertDontSee('Open Kmail app')->assertDontSee('secret');
    }

    public function test_association_files_describe_the_mobile_apps_without_redirects(): void
    {
        $fingerprint = implode(':', array_fill(0, 32, 'AB'));
        config(['mobile.callback_origin' => 'https://app.example.test', 'mobile.android_cert_sha256' => $fingerprint, 'mobile.apple_team_id' => 'ABCD123456']);

        $this->get('https://app.example.test/.well-known/assetlinks.json')->assertOk()
            ->assertJsonPath('0.target.package_name', 'com.kellservers.kmail')
            ->assertJsonPath('0.target.sha256_cert_fingerprints', [$fingerprint]);
        $this->get('https://app.example.test/.well-known/apple-app-site-association')->assertOk()
            ->assertJsonPath('applinks.details.0.appID', 'ABCD123456.com.kellservers.kmail')
            ->assertJsonPath('applinks.details.0.paths', ['/oauth/ios/callback']);
        $this->get('https://evil.test/.well-known/assetlinks.json')->assertNotFound();
        $this->get('https://evil.test/.well-known/apple-app-site-association')->assertNotFound();
    }

    public function test_association_files_require_real_signing_configuration(): void
    {
        config(['mobile.callback_origin' => 'https://app.example.test', 'mobile.android_cert_sha256' => null, 'mobile.apple_team_id' => null]);

        $this->get('https://app.example.test/.well-known/assetlinks.json')->assertServiceUnavailable();
        $this->get('https://app.example.test/.well-known/apple-app-site-association')->assertServiceUnavailable();
    }
}
