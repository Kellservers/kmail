<?php

namespace Tests\Feature\Http;

use App\Http\Middleware\WebmailRequestContext;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class WebmailErrorResponseTest extends TestCase
{
    public function test_errors_hide_internal_details_even_in_debug_mode(): void
    {
        config(['app.debug' => true]);
        Route::middleware(WebmailRequestContext::class)->get('/mail/accounts/test-failure', function (): never {
            throw new RuntimeException('secret-internal-mail-host');
        });

        $this->get('/mail/accounts/test-failure')->assertInternalServerError()
            ->assertJsonPath('errors.0.code', 'INTERNAL_ERROR')
            ->assertJsonPath('errors.0.retryable', false)
            ->assertJsonMissingPath('trace')
            ->assertDontSee('secret-internal-mail-host');
    }
}
